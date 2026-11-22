<?php
/**
 * Main ReviewsSettings class.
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
 * Product Review Settings class
 */
class ReviewsSettings {
	/**
	 * Widget Control Selectors
	 *
	 * @var array
	 */
	private static $widget;
	/**
	 * Widget Control Selectors
	 *
	 * @var array
	 */
	private static $selectors = [];
	/**
	 * Widget Field
	 *
	 * @param object $widget widget object.
	 *
	 * @return array
	 */
	public static function widget_fields( $widget ) {
		self::$widget    = $widget;
		self::$selectors = $widget->selectors;
		$fields          = self::heading_controls() +
		self::review_style() +
		ReviewsStarSettings::widget_fields( $widget ) +
		self::review_form() +
		self::form_button();
		return $fields;
	}
	/**
	 * Widget Field
	 *
	 * @return array
	 */
	public static function form_button() {
		$alignment = ControlHelper::alignment();
		unset( $alignment['justify'] );
		$fields = [
			'button_section_start'      => [
				'mode'  => 'section_start',
				'label' => esc_html__( 'Button', 'shopbuilder' ),
				'tab'   => 'style',
			],
			'button_typography'         => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Typography', 'shopbuilder' ),
				'selector' => self::$selectors['button_typography'],
			],
			'submit_button_height'      => [
				'mode'       => 'responsive',
				'label'      => esc_html__( 'Submit button height (px)', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min'  => 10,
						'max'  => 300,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 100,
				],
				'selectors'  => [
					self::$selectors['submit_button_height'] => 'height: {{SIZE}}{{UNIT}}!important;',
				],
			],
			'submit_button_alignment'   => [
				'label'     => esc_html__( 'Alignment', 'shopbuilder' ),
				'type'      => 'choose',
				'options'   => $alignment,
				'default'   => 'left',
				'selectors' => [
					self::$selectors['submit_button_alignment']['text-align'] => 'text-align: {{VALUE}} !important;',
					self::$selectors['submit_button_alignment']['float'] => 'float: none;',
				],
			],
			'button_tabs_start'         => [
				'mode' => 'tabs_start',
			],
			// Tab For normal view.
			'button_normal'             => [
				'mode'  => 'tab_start',
				'label' => esc_html__( 'Normal', 'shopbuilder' ),
			],
			'button_text_color_normal'  => [
				'label'     => esc_html__( 'Color', 'shopbuilder' ),
				'type'      => 'color',

				'separator' => 'default',
				'selectors' => [
					self::$selectors['button_text_color_normal'] => 'color: {{VALUE}};',
				],
			],
			'button_bg_color_normal'    => [
				'label'     => esc_html__( 'Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'alpha'     => true,
				'selectors' => [
					self::$selectors['button_bg_color_normal'] => 'background-color: {{VALUE}};',
				],
			],
			'button_border'             => [
				'mode'       => 'group',
				'type'       => 'border',
				'selector'   => self::$selectors['button_border'],
				'size_units' => [ 'px' ],
			],
			'button_normal_end'         => [
				'mode' => 'tab_end',
			],
			'button_hover'              => [
				'mode'  => 'tab_start',
				'label' => esc_html__( 'Hover', 'shopbuilder' ),
			],
			'button_text_color_hover'   => [
				'label'     => esc_html__( 'Color', 'shopbuilder' ),
				'type'      => 'color',

				'separator' => 'default',
				'selectors' => [
					self::$selectors['button_text_color_hover'] => 'color: {{VALUE}};',
				],
			],
			'button_bg_color_hover'     => [
				'label'     => esc_html__( 'Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'alpha'     => true,
				'selectors' => [
					self::$selectors['button_bg_color_hover'] => 'background-color: {{VALUE}};',
				],
			],
			'button_border_hover_color' => [
				'label'     => esc_html__( 'Border Color', 'shopbuilder' ),
				'type'      => 'color',

				'selectors' => [
					self::$selectors['button_border_hover_color'] => 'border-color: {{VALUE}};',
				],
			],
			'button_hover_end'          => [
				'mode' => 'tab_end',
			],
			'button_tabs_end'           => [
				'mode' => 'tabs_end',
			],
			'button_border_radius'      => [
				'label'      => esc_html__( 'Border Radius (px)', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'selectors'  => [
					self::$selectors['button_border_radius'] => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
			'button_padding'            => [
				'label'      => esc_html__( 'Padding (px)', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'selectors'  => [
					self::$selectors['button_padding'] => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'separator'  => 'before',
			],
			'button_margin'             => [
				'label'      => esc_html__( 'Margin (px)', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'selectors'  => [
					self::$selectors['button_margin'] => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
			'button_section_end'        => [
				'mode' => 'section_end',
			],
		];
		return $fields;
	}
	/**
	 * Widget Field
	 *
	 * @return array
	 */
	public static function review_form() {
		$fields = [
			'form_section_start'              => [
				'mode'  => 'section_start',
				'label' => esc_html__( 'Review Form Heading', 'shopbuilder' ),
				'tab'   => 'style',
			],
			'form_heading_typography'         => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Typography', 'shopbuilder' ),
				'selector' => self::$selectors['form_heading_typography'],
			],
			'form_heading_color'              => [
				'label'     => esc_html__( 'Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					self::$selectors['form_heading_color'] => 'color: {{VALUE}};',
				],
			],
			'noform_heading_text_color'       => [
				'label'     => esc_html__( 'No Form Text Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					self::$selectors['noform_heading_color'] => 'color: {{VALUE}} !important;',
				],
			],
			'noform_heading_color'            => [
				'label'     => esc_html__( 'No Form Text Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					self::$selectors['noform_heading_color'] => 'background-color: {{VALUE}} !important;',
				],
			],
			'form_title_margin'               => [
				'label'      => esc_html__( 'Margin (px)', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'selectors'  => [
					self::$selectors['form_title_margin'] => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; padding: 0;',
				],
				'separator'  => 'before',
			],
			'formheading_section_end'         => [
				'mode' => 'section_end',
			],
			'review_form_section_start'       => [
				'mode'  => 'section_start',
				'label' => esc_html__( 'Review Form', 'shopbuilder' ),
				'tab'   => 'style',
			],
			'review_label_heading'            => [
				'type'            => 'html',
				'raw'             => sprintf(
					'<h3 class="rtsb-elementor-group-heading">%s</h3>',
					esc_html__( 'Input Label', 'shopbuilder' )
				),
				'content_classes' => 'elementor-panel-heading-title',
				'separator'       => 'default',
			],
			'input_label_typography'          => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Typography', 'shopbuilder' ),
				'selector' => self::$selectors['input_label_typography'],
				'exclude'  => [ 'font_family', 'text_decoration', 'font_style' ], // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
			],
			'review_label_color'              => [
				'label'     => esc_html__( 'Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					self::$selectors['review_label_color'] => 'color: {{VALUE}} ',
				],
			],
			'review_label_required'           => [
				'label'     => esc_html__( 'Required Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					self::$selectors['review_label_required'] => 'color: {{VALUE}}',
				],
			],
			'review_input_heading'            => [
				'type'            => 'html',
				'raw'             => sprintf(
					'<h3 class="rtsb-elementor-group-heading">%s</h3>',
					esc_html__( 'Form Input', 'shopbuilder' )
				),
				'content_classes' => 'elementor-panel-heading-title',
				'separator'       => 'before',
			],
			'label_input_text_typography'     => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Typography', 'shopbuilder' ),
				'selector' => self::$selectors['label_input_text_typography'],
			],
			'review_input_color'              => [
				'label'     => esc_html__( 'Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					self::$selectors['review_input_color'] => 'color: {{VALUE}};',
				],
			],
			'review_input_border_color'       => [
				'label'     => esc_html__( 'Border Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					self::$selectors['review_input_border_color'] => 'border-color: {{VALUE}};',
				],
			],
			'review_input_border_color_focus' => [
				'label'     => esc_html__( 'Focus Border Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					self::$selectors['review_input_border_color_focus'] => 'border-color: {{VALUE}} !important;outline-color: {{VALUE}} !important;',
				],
			],
			'review_comment_field_height'     => [
				'mode'       => 'responsive',
				'label'      => esc_html__( 'Comment field height (px)', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min'  => 50,
						'max'  => 300,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 100,
				],
				'selectors'  => [
					self::$selectors['review_comment_field_height'] => 'height: {{SIZE}}{{UNIT}}!important;',
				],
			],
			'review_form_rating_size'         => [
				'mode'       => 'responsive',
				'label'      => esc_html__( 'Rating icon size (px)', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min'  => 10,
						'max'  => 100,
						'step' => 1,
					],
				],
				'selectors'  => [
					self::$selectors['review_form_rating_size'] => 'font-size: {{SIZE}}{{UNIT}};',
				],
			],
			'review_field_spacing'            => [
				'label'      => esc_html__( 'Field Spacing (px)', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 100,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 15,
				],
				'selectors'  => [
					self::$selectors['review_field_spacing']['margin-0']      => 'margin: 0;',
					self::$selectors['review_field_spacing']['margin-buttom']  => 'margin-bottom: {{SIZE}}{{UNIT}}!important;',
				],
			],
			'review_input_border_radius'      => [
				'label'      => esc_html__( 'Inputs Border Radius (px)', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 100,
						'step' => 1,
					],
				],
				'default'    => [
					'unit' => 'px',
					'size' => 0,
				],
				'selectors'  => [
					self::$selectors['review_input_border_radius'] => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			],
			'review_input_padding'            => [
				'label'      => esc_html__( 'Inputs Padding (px)', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'selectors'  => [
					self::$selectors['review_input_padding'] => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
			'review_form_section_end'         => [
				'mode' => 'section_end',
			],
		];
		return $fields;
	}
	/**
	 * Widget Field
	 *
	 * @return array
	 */
	public static function heading_controls() {
		$fields = [
			'heading_section_start'     => [
				'mode'  => 'section_start',
				'label' => esc_html__( 'Review Heading', 'shopbuilder' ),
				'tab'   => 'style',
			],
			'review_heading_typography' => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Typography', 'shopbuilder' ),
				'selector' => self::$selectors['review_heading_typography'],
			],
			'review_heading_color'      => [
				'label'     => esc_html__( 'Color', 'shopbuilder' ),
				'type'      => 'color',

				'selectors' => [
					self::$selectors['review_heading_color'] => 'color: {{VALUE}};',
				],
			],
			'review_title_margin'       => [
				'label'      => esc_html__( 'Margin (px)', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'selectors'  => [
					self::$selectors['review_title_margin'] => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}}; padding: 0;',
				],
				'separator'  => 'before',
			],
			'heading_section_end'       => [
				'mode' => 'section_end',
			],
		];
		return $fields;
	}
	/**
	 * Widget Field
	 *
	 * @return array
	 */
	public static function review_style() {
		$fields = [
			'review_style_start'     => [
				'mode'  => 'section_start',
				'label' => esc_html__( 'Review Style', 'shopbuilder' ),
				'tab'   => 'style',
			],
			'review_meta_color'      => [
				'label'       => esc_html__( 'Meta Color', 'shopbuilder' ),
				'type'        => 'color',
				'separator'   => 'default',
				'description' => esc_html__( 'Date, Author', 'shopbuilder' ),
				'selectors'   => [
					self::$selectors['review_meta_color'] => 'color: {{VALUE}};',
				],
			],
			'description_color'      => [
				'label'     => esc_html__( 'Description Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					self::$selectors['description_color'] => 'color: {{VALUE}};',
				],
			],
			'review_border'          => [
				'mode'       => 'group',
				'type'       => 'border',
				'selector'   => self::$selectors['review_border'],
				'size_units' => [ 'px' ],
			],
			'review_meta_typography' => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Meta Typography', 'shopbuilder' ),
				'selector' => self::$selectors['review_meta_typography'],
			],
			'review_desc_typography' => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Description Typography', 'shopbuilder' ),
				'selector' => self::$selectors['review_desc_typography'],
				'exclude'  => [ 'font_family', 'text_decoration', 'font_style' ], // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude
			],
			'review_padding'         => [
				'label'      => esc_html__( 'Padding (px)', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'selectors'  => [
					self::$selectors['review_padding'] => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
				'separator'  => 'before',
			],
			'review_single_spacing'  => [
				'label'      => esc_html__( 'Single Review Spacing (px)', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min'  => 0,
						'max'  => 100,
						'step' => 1,
					],
				],
				'selectors'  => [
					self::$selectors['review_single_spacing'] => 'margin-bottom: {{SIZE}}{{UNIT}}; padding-bottom: {{SIZE}}{{UNIT}};',
				],
				'separator'  => 'before',
			],
			'review_style_end'       => [
				'mode' => 'section_end',
			],
		];
		return $fields;
	}

	/**
	 * Review layout fields: the rating summary, its "Write a review" button and the
	 * "Author on Top" review card.
	 *
	 * Only the free Product Reviews and Product Tabs widgets render these, so they
	 * call this method; widget_fields() stays as it is for the other widgets that
	 * share it.
	 *
	 * @param object $widget    Widget object.
	 * @param array  $fields    The widget's fields, including widget_fields().
	 * @param string $after     Content section key to add the layout section after.
	 *                          Empty or missing: the section goes first.
	 * @param array  $condition Condition for the new sections (e.g. Reviews tab on).
	 *
	 * @return array
	 */
	public static function layout_fields( $widget, $fields, $after = '', $condition = [] ) {
		self::$selectors = $widget->selectors;

		$layout = [
			'review_layout_section_start' => [
				'mode'  => 'section_start',
				'label' => esc_html__( 'Reviews Layout', 'shopbuilder' ),
			],
			'review_summary'              => [
				'label'       => esc_html__( 'Show Rating Summary?', 'shopbuilder' ),
				'type'        => 'switch',
				'description' => esc_html__( 'Show the average rating, the review count and rating bars beside the reviews.', 'shopbuilder' ),
			],
			'review_summary_hide_button'  => [
				'label'     => esc_html__( 'Hide "Write a Review" Button?', 'shopbuilder' ),
				'type'      => 'switch',
				'condition' => [
					'review_summary' => 'yes',
				],
			],
			'review_summary_button_text'  => [
				'label'       => esc_html__( 'Button Text', 'shopbuilder' ),
				'type'        => 'text',
				'placeholder' => esc_html__( 'Write a review', 'shopbuilder' ),
				'condition'   => [
					'review_summary'              => 'yes',
					'review_summary_hide_button!' => 'yes',
				],
			],
			'review_summary_empty'        => self::review_empty_switch(
				[
					'review_summary' => 'yes',
				]
			),
			'review_card_layout'          => [
				'label'        => esc_html__( 'Review Card Layout', 'shopbuilder' ),
				'type'         => 'select',
				'options'      => [
					''           => esc_html__( 'Default', 'shopbuilder' ),
					'author-top' => esc_html__( 'Author on Top', 'shopbuilder' ),
				],
				'description'  => esc_html__( 'Author on Top: avatar, name and date first, then the stars and the review, all inside the card.', 'shopbuilder' ),
				'prefix_class' => 'rtsb-review-card-',
				'render_type'  => 'template',
				'separator'    => 'before',
			],
		];

		// Opt-in display switches: CSS only, nothing is output until one is turned on.
		$layout += self::review_display_fields();

		$layout += [
			'review_layout_section_end' => [
				'mode' => 'section_end',
			],
		];

		if ( $condition ) {
			$layout['review_layout_section_start']['condition'] = $condition;
		}

		$fields = $after && isset( $fields[ $after ] ) ? Fns::insert_controls( $after, $fields, $layout, true ) : $layout + $fields;
		$fields = Fns::insert_controls( 'review_border', $fields, self::review_card_radius(), true );
		$fields = Fns::insert_controls( 'review_style_end', $fields, self::review_card_fields() );
		$fields = Fns::insert_controls( 'review_form_section_end', $fields, self::review_form_box_fields() );

		$fields = Fns::insert_controls( 'review_author_color', $fields, self::review_date_fields(), true );
		$fields = Fns::insert_controls( 'review_style_end', $fields, self::review_summary_styles( $condition ), true );

		// "No reviews yet" box: its score, text and button use the summary styles above.
		$empty_on = array_merge(
			$condition,
			[
				'review_summary'       => 'yes',
				'review_summary_empty' => 'yes',
			]
		);

		return Fns::insert_controls( 'review_summary_style_end', $fields, self::review_empty_box_styles( $empty_on ), true );
	}

	/**
	 * "No reviews yet" box for widgets without the rating summary (pro Advanced
	 * Product Tabs): the switch and button options, the box styles, and the
	 * summary's score, text and "Write a Review" button styles, under the same
	 * control IDs as in the free review widgets.
	 *
	 * @param object $widget    Widget object (its selectors include the reviews selectors).
	 * @param array  $condition Condition shared by the widget's review sections.
	 *
	 * @return array
	 */
	public static function empty_box_fields( $widget, $condition = [] ) {
		self::$selectors = $widget->selectors;

		if ( empty( self::$selectors['review_empty_box'] ) ) {
			return [];
		}

		$empty_on = array_merge(
			$condition,
			[
				'review_summary_empty' => 'yes',
			]
		);

		$content = [
			'review_empty_section_start' => [
				'mode'      => 'section_start',
				'label'     => esc_html__( 'No Reviews Box', 'shopbuilder' ),
				'condition' => $condition,
			],
			'review_summary_empty'       => self::review_empty_switch(),
			'review_summary_hide_button' => [
				'label'     => esc_html__( 'Hide "Write a Review" Button?', 'shopbuilder' ),
				'type'      => 'switch',
				'condition' => $empty_on,
			],
			'review_summary_button_text' => [
				'label'       => esc_html__( 'Button Text', 'shopbuilder' ),
				'type'        => 'text',
				'placeholder' => esc_html__( 'Write a review', 'shopbuilder' ),
				'condition'   => array_merge(
					$empty_on,
					[
						'review_summary_hide_button!' => 'yes',
					]
				),
			],
			'review_empty_section_end'   => [
				'mode' => 'section_end',
			],
		];

		// Reuse the summary's control definitions, so the IDs and CSS are the same.
		$summary = self::review_summary_styles( $empty_on );
		$reused  = [];
		$button  = [];

		foreach ( $summary as $id => $field ) {
			if ( in_array( $id, [ 'review_summary_gap', 'review_score_heading', 'review_score_typo', 'review_score_color', 'review_summary_text_typo', 'review_summary_text_color' ], true ) ) {
				$reused[ $id ] = $field;
			} elseif ( 0 === strpos( $id, 'review_write_btn_' ) ) {
				$button[ $id ] = $field;
			}
		}

		unset( $reused['review_summary_text_color']['description'] );
		$reused['review_summary_gap']['label'] = esc_html__( 'Gap to Review Form (px)', 'shopbuilder' );

		$button['review_write_btn_style_start']['condition'] = array_merge(
			$empty_on,
			[
				'review_summary_hide_button!' => 'yes',
			]
		);

		return $content + self::review_empty_box_styles( $empty_on, $reused ) + $button;
	}

	/**
	 * "Show When No Reviews?" switch.
	 *
	 * @param array $condition Condition for the switch.
	 *
	 * @return array
	 */
	private static function review_empty_switch( $condition = [] ) {
		$field = [
			'label'       => esc_html__( 'Show When No Reviews?', 'shopbuilder' ),
			'type'        => 'switch',
			'description' => esc_html__( 'Before the first review, show a compact box (0.0, a short note and the "Write a Review" button) in place of the "There are no reviews yet." text.', 'shopbuilder' ),
		];

		if ( $condition ) {
			$field['condition'] = $condition;
		}

		return $field;
	}

	/**
	 * "No reviews yet" box style section.
	 *
	 * @param array $condition Section condition.
	 * @param array $extra     More controls to add at the end of the section.
	 *
	 * @return array
	 */
	private static function review_empty_box_styles( $condition, $extra = [] ) {
		if ( empty( self::$selectors['review_empty_box'] ) ) {
			return [];
		}

		return [
			'review_empty_style_start' => [
				'mode'      => 'section_start',
				'label'     => esc_html__( 'No Reviews Box', 'shopbuilder' ),
				'tab'       => 'style',
				'condition' => $condition,
			],
			'review_empty_bg_color'    => [
				'label'     => esc_html__( 'Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'alpha'     => true,
				'selectors' => [
					self::$selectors['review_empty_box'] => 'background-color: {{VALUE}};',
				],
			],
			'review_empty_padding'     => [
				'label'      => esc_html__( 'Padding', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px', 'em' ],
				'selectors'  => [
					self::$selectors['review_empty_box'] => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
			'review_empty_border'      => [
				'mode'     => 'group',
				'type'     => 'border',
				'label'    => esc_html__( 'Border', 'shopbuilder' ),
				'selector' => self::$selectors['review_empty_box'],
			],
			'review_empty_radius'      => [
				'label'      => esc_html__( 'Border Radius', 'shopbuilder' ),
				'type'       => 'dimensions',
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					self::$selectors['review_empty_box'] => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
			'review_empty_items_gap'   => [
				'label'      => esc_html__( 'Items Gap (px)', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 60,
					],
				],
				'selectors'  => [
					self::$selectors['review_empty_box'] => 'gap: {{SIZE}}{{UNIT}};',
				],
			],
			'review_empty_title_typo'  => [
				'mode'      => 'group',
				'type'      => 'typography',
				'label'     => esc_html__( 'Title Typography', 'shopbuilder' ),
				'separator' => 'before',
				'selector'  => self::$selectors['review_empty_title'],
			],
			'review_empty_title_color' => [
				'label'       => esc_html__( 'Title Color', 'shopbuilder' ),
				'type'        => 'color',
				'description' => esc_html__( '"There are no reviews yet."', 'shopbuilder' ),
				'selectors'   => [
					self::$selectors['review_empty_title'] => 'color: {{VALUE}};',
				],
			],
		] + $extra + [
			'review_empty_style_end' => [
				'mode' => 'section_end',
			],
		];
	}

	/**
	 * Review date typography and color (themes such as Astra shrink the date).
	 *
	 * @return array
	 */
	private static function review_date_fields() {
		if ( empty( self::$selectors['review_date'] ) ) {
			return [];
		}

		return [
			'review_date_typo'  => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Date Typography', 'shopbuilder' ),
				'selector' => self::$selectors['review_date'],
			],
			'review_date_color' => [
				'label'     => esc_html__( 'Date Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					self::$selectors['review_date'] => 'color: {{VALUE}};',
				],
			],
		];
	}

	/**
	 * Display switches for a compact review list: summary on one line without bars,
	 * no list heading, avatars or per-review stars, and the date at the end of the
	 * name row. Each one only adds CSS when turned on.
	 *
	 * @return array
	 */
	private static function review_display_fields() {
		$selectors = self::$selectors;

		if ( empty( $selectors['review_summary_bars'] ) ) {
			return [];
		}

		return [
			'review_summary_hide_bars' => [
				'label'     => esc_html__( 'Hide Rating Bars?', 'shopbuilder' ),
				'type'      => 'switch',
				'separator' => 'before',
				'condition' => [
					'review_summary' => 'yes',
				],
				'selectors' => [
					$selectors['review_summary_bars'] => 'display: none;',
				],
			],
			'review_summary_inline'    => [
				'label'       => esc_html__( 'Score and Count on One Line?', 'shopbuilder' ),
				'type'        => 'switch',
				'description' => esc_html__( 'e.g. "4.7 out of 5  Based on 3 reviews".', 'shopbuilder' ),
				'condition'   => [
					'review_summary' => 'yes',
				],
				'selectors'   => [
					$selectors['review_summary']      => 'flex-direction: row; flex-wrap: wrap; align-items: baseline; column-gap: 0.75em;',
					$selectors['review_summary_head'] => 'display: inline-flex; align-items: baseline; gap: 0.35em;',
					$selectors['review_summary_full'] => 'flex: 0 0 100%;',
				],
			],
			'review_hide_heading'      => [
				'label'     => esc_html__( 'Hide Reviews Heading?', 'shopbuilder' ),
				'type'      => 'switch',
				'separator' => 'before',
				'selectors' => [
					$selectors['review_heading'] => 'display: none;',
				],
			],
			'review_hide_avatar'       => [
				'label'     => esc_html__( 'Hide Avatar?', 'shopbuilder' ),
				'type'      => 'switch',
				'selectors' => [
					$selectors['review_avatar_any']   => 'display: none;',
					$selectors['review_comment_text'] => 'margin-left: 0 !important; margin-right: 0 !important;',
				],
			],
			'review_hide_rating'       => [
				'label'     => esc_html__( 'Hide Stars in Reviews?', 'shopbuilder' ),
				'type'      => 'switch',
				'selectors' => [
					$selectors['review_item_rating'] => 'display: none;',
				],
			],
			'review_date_position'     => [
				'label'                => esc_html__( 'Review Date Position', 'shopbuilder' ),
				'type'                 => 'select',
				'options'              => [
					''    => esc_html__( 'Default', 'shopbuilder' ),
					'end' => esc_html__( 'End of Name Row', 'shopbuilder' ),
				],
				'selectors_dictionary' => [
					'end' => 'display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: 4px 12px;',
				],
				'selectors'            => [
					$selectors['review_meta_row']  => '{{VALUE}}',
					$selectors['review_meta_dash'] => 'display: none;',
				],
			],
		];
	}

	/**
	 * Review card radius field.
	 *
	 * @return array
	 */
	private static function review_card_radius() {
		return [
			'review_card_radius' => [
				'label'      => esc_html__( 'Border Radius', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 50,
					],
				],
				'selectors'  => [
					self::$selectors['review_card'] => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			],
		];
	}

	/**
	 * Review form box fields: the box around the review form. Some themes draw it
	 * (Astra: a square grey border and padding on `#review_form`).
	 *
	 * @return array
	 */
	private static function review_form_box_fields() {
		return [
			'review_form_box_heading' => [
				'type'            => 'html',
				'raw'             => sprintf(
					'<h3 class="rtsb-elementor-group-heading">%s</h3>',
					esc_html__( 'Form Box', 'shopbuilder' )
				),
				'content_classes' => 'elementor-panel-heading-title',
				'separator'       => 'before',
			],
			'review_form_box_bg'      => [
				'label'     => esc_html__( 'Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'alpha'     => true,
				'selectors' => [
					self::$selectors['review_form_box'] => 'background-color: {{VALUE}};',
				],
			],
			'review_form_box_border'  => [
				'mode'       => 'group',
				'type'       => 'border',
				'selector'   => self::$selectors['review_form_box'],
				'size_units' => [ 'px' ],
			],
			'review_form_box_radius'  => [
				'label'      => esc_html__( 'Border Radius', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 50,
					],
				],
				'selectors'  => [
					self::$selectors['review_form_box'] => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			],
			'review_form_box_padding' => [
				'label'      => esc_html__( 'Padding (px)', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				// The padding is the whole inner space: themes add outer margins to the
				// first field and the submit row (Astra: 15px and 6px).
				'selectors'  => [
					self::$selectors['review_form_box'] => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					self::$selectors['review_form_box_first'] => 'margin-top: 0;',
					self::$selectors['review_form_box_last'] => 'margin-bottom: 0;',
				],
			],
		];
	}

	/**
	 * Review card author and avatar fields.
	 *
	 * @return array
	 */
	private static function review_card_fields() {
		$author_top = [
			'review_card_layout' => 'author-top',
		];

		return [
			'review_author_typo'   => [
				'mode'      => 'group',
				'type'      => 'typography',
				'label'     => esc_html__( 'Author Name Typography', 'shopbuilder' ),
				'selector'  => self::$selectors['review_author'],
				'separator' => 'before',
			],
			'review_author_color'  => [
				'label'     => esc_html__( 'Author Name Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					self::$selectors['review_author'] => 'color: {{VALUE}};',
				],
			],
			'review_avatar_size'   => [
				'label'      => esc_html__( 'Avatar Size (px)', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 16,
						'max' => 120,
					],
				],
				'condition'  => $author_top,
				'separator'  => 'before',
				'selectors'  => [
					self::$selectors['review_avatar'] => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}};',
				],
			],
			'review_avatar_radius' => [
				'label'      => esc_html__( 'Avatar Radius', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px', '%' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 60,
					],
					'%'  => [
						'min' => 0,
						'max' => 50,
					],
				],
				'condition'  => $author_top,
				'selectors'  => [
					self::$selectors['review_avatar'] => 'border-radius: {{SIZE}}{{UNIT}};',
				],
			],
			'review_avatar_gap'    => [
				'label'      => esc_html__( 'Avatar Gap (px)', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 60,
					],
				],
				'condition'  => $author_top,
				'selectors'  => [
					self::$selectors['review_card'] => 'column-gap: {{SIZE}}{{UNIT}};',
				],
			],
			'review_card_gap'      => [
				'label'       => esc_html__( 'Content Gap (px)', 'shopbuilder' ),
				'type'        => 'slider',
				'size_units'  => [ 'px' ],
				'range'       => [
					'px' => [
						'min' => 0,
						'max' => 60,
					],
				],
				'description' => esc_html__( 'Space between the author row, the stars and the review.', 'shopbuilder' ),
				'condition'   => $author_top,
				'selectors'   => [
					self::$selectors['review_card'] => 'row-gap: {{SIZE}}{{UNIT}};',
				],
			],
		];
	}

	/**
	 * Rating summary and "Write a review" button style sections.
	 *
	 * @param array $condition Condition shared by the widget's review sections.
	 *
	 * @return array
	 */
	private static function review_summary_styles( $condition ) {
		$summary_on = array_merge(
			$condition,
			[
				'review_summary' => 'yes',
			]
		);

		return [
			'review_summary_style_start'          => [
				'mode'      => 'section_start',
				'label'     => esc_html__( 'Rating Summary', 'shopbuilder' ),
				'tab'       => 'style',
				'condition' => $summary_on,
			],
			'review_summary_width'                => [
				'label'      => esc_html__( 'Summary Width (px)', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 160,
						'max' => 600,
					],
				],
				'selectors'  => [
					self::$selectors['review_summary'] => 'max-width: {{SIZE}}{{UNIT}};',
				],
			],
			'review_summary_gap'                  => [
				'label'      => esc_html__( 'Gap to Reviews (px)', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 120,
					],
				],
				'selectors'  => [
					self::$selectors['review_summary_wrap'] => 'gap: {{SIZE}}{{UNIT}};',
				],
			],
			'review_summary_spacing'              => [
				'label'      => esc_html__( 'Items Gap (px)', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 60,
					],
				],
				'selectors'  => [
					self::$selectors['review_summary'] => 'gap: {{SIZE}}{{UNIT}};',
				],
			],
			'review_score_heading'                => [
				'type'            => 'html',
				'raw'             => sprintf(
					'<h3 class="rtsb-elementor-group-heading">%s</h3>',
					esc_html__( 'Score', 'shopbuilder' )
				),
				'content_classes' => 'elementor-panel-heading-title',
				'separator'       => 'before',
			],
			'review_score_typo'                   => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Score Typography', 'shopbuilder' ),
				'selector' => self::$selectors['review_score'],
			],
			'review_score_color'                  => [
				'label'     => esc_html__( 'Score Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					self::$selectors['review_score'] => 'color: {{VALUE}};',
				],
			],
			'review_summary_text_typo'            => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Text Typography', 'shopbuilder' ),
				'selector' => self::$selectors['review_summary_text'],
			],
			'review_summary_text_color'           => [
				'label'       => esc_html__( 'Text Color', 'shopbuilder' ),
				'type'        => 'color',
				'description' => esc_html__( '"out of 5" and "Based on … reviews".', 'shopbuilder' ),
				'selectors'   => [
					self::$selectors['review_summary_text'] => 'color: {{VALUE}};',
				],
			],
			'review_bar_heading'                  => [
				'type'            => 'html',
				'raw'             => sprintf(
					'<h3 class="rtsb-elementor-group-heading">%s</h3>',
					esc_html__( 'Rating Bars', 'shopbuilder' )
				),
				'content_classes' => 'elementor-panel-heading-title',
				'separator'       => 'before',
			],
			'review_bar_fill_color'               => [
				'label'     => esc_html__( 'Bar Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					self::$selectors['review_bar_fill'] => 'background-color: {{VALUE}};',
				],
			],
			'review_bar_track_color'              => [
				'label'     => esc_html__( 'Track Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					self::$selectors['review_bar_track'] => 'background-color: {{VALUE}};',
				],
			],
			'review_bar_height'                   => [
				'label'      => esc_html__( 'Bar Height (px)', 'shopbuilder' ),
				'type'       => 'slider',
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 2,
						'max' => 24,
					],
				],
				'selectors'  => [
					self::$selectors['review_bar_track'] => 'height: {{SIZE}}{{UNIT}};',
				],
			],
			'review_bar_text_typo'                => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Bar Text Typography', 'shopbuilder' ),
				'selector' => self::$selectors['review_bar_text'],
			],
			'review_bar_text_color'               => [
				'label'     => esc_html__( 'Bar Text Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					self::$selectors['review_bar_text'] => 'color: {{VALUE}};',
				],
			],
			'review_summary_style_end'            => [
				'mode' => 'section_end',
			],
			'review_write_btn_style_start'        => [
				'mode'      => 'section_start',
				'label'     => esc_html__( 'Write a Review Button', 'shopbuilder' ),
				'tab'       => 'style',
				'condition' => array_merge(
					$summary_on,
					[
						'review_summary_hide_button!' => 'yes',
					]
				),
			],
			'review_write_btn_typo'               => [
				'mode'     => 'group',
				'type'     => 'typography',
				'label'    => esc_html__( 'Typography', 'shopbuilder' ),
				'selector' => self::$selectors['review_write_btn'],
			],
			'review_write_btn_tabs_start'         => [
				'mode' => 'tabs_start',
			],
			'review_write_btn_normal'             => [
				'mode'  => 'tab_start',
				'label' => esc_html__( 'Normal', 'shopbuilder' ),
			],
			'review_write_btn_color'              => [
				'label'     => esc_html__( 'Color', 'shopbuilder' ),
				'type'      => 'color',
				'separator' => 'default',
				'selectors' => [
					self::$selectors['review_write_btn'] => 'color: {{VALUE}};',
				],
			],
			'review_write_btn_bg_color'           => [
				'label'     => esc_html__( 'Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'alpha'     => true,
				'selectors' => [
					self::$selectors['review_write_btn'] => 'background-color: {{VALUE}};',
				],
			],
			'review_write_btn_border'             => [
				'mode'       => 'group',
				'type'       => 'border',
				'selector'   => self::$selectors['review_write_btn'],
				'size_units' => [ 'px' ],
			],
			'review_write_btn_normal_end'         => [
				'mode' => 'tab_end',
			],
			'review_write_btn_hover'              => [
				'mode'  => 'tab_start',
				'label' => esc_html__( 'Hover', 'shopbuilder' ),
			],
			'review_write_btn_hover_color'        => [
				'label'     => esc_html__( 'Color', 'shopbuilder' ),
				'type'      => 'color',
				'separator' => 'default',
				'selectors' => [
					self::$selectors['review_write_btn_hover'] => 'color: {{VALUE}};',
				],
			],
			'review_write_btn_hover_bg_color'     => [
				'label'     => esc_html__( 'Background Color', 'shopbuilder' ),
				'type'      => 'color',
				'alpha'     => true,
				'selectors' => [
					self::$selectors['review_write_btn_hover'] => 'background-color: {{VALUE}};',
				],
			],
			'review_write_btn_hover_border_color' => [
				'label'     => esc_html__( 'Border Color', 'shopbuilder' ),
				'type'      => 'color',
				'selectors' => [
					self::$selectors['review_write_btn_hover'] => 'border-color: {{VALUE}};',
				],
			],
			'review_write_btn_hover_end'          => [
				'mode' => 'tab_end',
			],
			'review_write_btn_tabs_end'           => [
				'mode' => 'tabs_end',
			],
			'review_write_btn_radius'             => [
				'label'      => esc_html__( 'Border Radius (px)', 'shopbuilder' ),
				'type'       => 'dimensions',
				'size_units' => [ 'px' ],
				'separator'  => 'before',
				'selectors'  => [
					self::$selectors['review_write_btn'] => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
			'review_write_btn_padding'            => [
				'label'      => esc_html__( 'Padding (px)', 'shopbuilder' ),
				'type'       => 'dimensions',
				'mode'       => 'responsive',
				'size_units' => [ 'px' ],
				'selectors'  => [
					self::$selectors['review_write_btn'] => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			],
			'review_write_btn_style_end'          => [
				'mode' => 'section_end',
			],
		];
	}
}
