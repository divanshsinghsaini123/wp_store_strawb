<?php
/**
 * List Available Addons.
 *
 * Returns the Premium Addons global features — Equal Height, Display Conditions, Floating
 * Effects, Global Tooltips, the Premium Addons Pro global and container addons, and the
 * rest — each with the key to toggle it, its title, a short description, whether it is
 * enabled and whether this install can use it.
 *
 * @package PremiumAddons
 */

namespace PremiumAddons\Includes\Abilities\Discovery;

use PremiumAddons\Admin\Includes\Admin_Helper;
use PremiumAddons\Includes\Abilities\Helpers;
use PremiumAddons\Includes\Helper_Functions;

use PremiumAddons\Includes\Abilities\Contracts\Ability_Handler;

if ( ! defined( 'ABSPATH' ) ) {
	exit();
}

/**
 * Ability handler.
 */
class List_Pa_Addons implements Ability_Handler {

	/**
	 * Get the short ability name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'list-pa-addons';
	}

	/**
	 * Get the ability registration arguments.
	 *
	 * @return array
	 */
	public function get_registration_args() {
		return array(
			'label'               => __( 'List Available Addons', 'premium-addons-for-elementor' ),
			'description'         => __( 'Lists the Premium Addons global features, including the Premium Addons Pro global and container addons, each with its key, title, description, whether it is enabled and whether this install can use it. A Premium Addons Pro feature on a site without Pro comes back with available false, an upgrade_link and a demo_url to show the user.', 'premium-addons-for-elementor' ),
			'category'            => 'pa-discovery',
			'output_schema'       => array(
				'type'        => 'object',
				'description' => __( 'The Premium Addons global features.', 'premium-addons-for-elementor' ),
				'properties'  => array(
					'features' => array(
						'type'        => 'array',
						'description' => __( 'The available global features.', 'premium-addons-for-elementor' ),
						'items'       => array(
							'type'       => 'object',
							'properties' => array(
								'key'          => array(
									'type'        => 'string',
									'description' => __( 'The feature key — the enabled-element setting id used to toggle it (e.g. premium-equal-height, pa-display-conditions).', 'premium-addons-for-elementor' ),
								),
								'title'        => array(
									'type'        => 'string',
									'description' => __( 'The human-readable feature name shown in the dashboard.', 'premium-addons-for-elementor' ),
								),
								'description'  => array(
									'type'        => 'string',
									'description' => __( 'A short sentence describing what the feature does. Empty when the dashboard has none.', 'premium-addons-for-elementor' ),
								),
								'is_pro'       => array(
									'type'        => 'boolean',
									'description' => __( 'True when the feature is part of Premium Addons Pro.', 'premium-addons-for-elementor' ),
								),
								'available'    => array(
									'type'        => 'boolean',
									'description' => __( 'True when this install can use the feature. False for a Premium Addons Pro feature when Pro is not installed.', 'premium-addons-for-elementor' ),
								),
								'enabled'      => array(
									'type'        => 'boolean',
									'description' => __( 'True when the feature is switched on in the Premium Addons dashboard.', 'premium-addons-for-elementor' ),
								),
								'requires'     => array(
									'type'        => 'string',
									'description' => __( 'Present when available is false: the plugin that unlocks the feature (premium-addons-pro).', 'premium-addons-for-elementor' ),
								),
								'upgrade_link' => array(
									'type'        => 'string',
									'description' => __( 'Present when available is false: where the user unlocks the feature. Show it to the user.', 'premium-addons-for-elementor' ),
								),
								'demo_url'     => array(
									'type'        => 'string',
									'description' => __( 'Present when available is false: a live demo of the feature. Show it to the user.', 'premium-addons-for-elementor' ),
								),
							),
						),
					),
				),
			),
			'permission_callback' => function () {
				return Admin_Helper::check_user_can( 'edit_posts' );
			},
			'meta'                => array(
				'show_in_rest' => true,
				'mcp'          => array( 'public' => true ),
				'annotations'  => array(
					'readonly'    => true,
					'destructive' => false,
					'idempotent'  => true,
				),
			),
		);
	}

	/**
	 * Execute the ability.
	 *
	 * @param array|null $input Ability input.
	 * @return array|\WP_Error
	 */
	public function execute( $input = null ) {

		$enabled  = Admin_Helper::get_enabled_elements();
		$has_pro  = Helper_Functions::check_papro_version();
		$upsell   = $has_pro ? null : Helpers::get_pro_upsell();
		$features = array();

		foreach ( $this->get_feature_elements() as $element ) {
			$features[] = $this->format_feature( $element, $enabled, $has_pro, $upsell );
		}

		return array( 'features' => $features );
	}

	/**
	 * The dashboard's global features plus the Pro container addons listed among the widgets.
	 *
	 * @return array elements.php entries, unique by key.
	 */
	private function get_feature_elements() {

		$list = Admin_Helper::get_elements_list();

		$global_features  = $list['cat-13']['elements'] ?? array();
		$container_addons = array_filter(
			$list['cat-1']['elements'] ?? array(),
			function ( $element ) {
				return ! empty( $element['is_global'] );
			}
		);

		$features = array();

		foreach ( array_merge( $global_features, $container_addons ) as $element ) {

			// Internal-only toggles (e.g. premium-assets-generator) carry a key but no
			// user-facing title — they are not features to surface here.
			if ( empty( $element['title'] ) || isset( $features[ $element['key'] ] ) ) {
				continue;
			}

			$features[ $element['key'] ] = $element;
		}

		return array_values( $features );
	}

	/**
	 * Build one feature row.
	 *
	 * @param array      $element elements.php entry.
	 * @param array      $enabled Enabled-elements map.
	 * @param bool       $has_pro Whether Premium Addons Pro is installed.
	 * @param array|null $upsell  Helpers::get_pro_upsell() result, null when Pro is installed.
	 * @return array
	 */
	private function format_feature( $element, $enabled, $has_pro, $upsell ) {

		$is_pro    = ! empty( $element['is_pro'] );
		$available = ! $is_pro || $has_pro;

		$feature = array(
			'key'         => $element['key'],
			'title'       => $element['title'],
			'description' => $element['desc'] ?? '',
			'is_pro'      => $is_pro,
			'available'   => $available,
			'enabled'     => ! empty( $enabled[ $element['key'] ] ),
		);

		if ( ! $available ) {
			$feature['requires']     = 'premium-addons-pro';
			$feature['upgrade_link'] = $upsell['upgrade_link'] ?? '';
			$feature['demo_url']     = Helpers::get_pro_element_demo_link( $element );
		}

		return $feature;
	}
}
