<?php

namespace ElementsKit_Lite\Config;

defined( 'ABSPATH' ) || exit;
class Module_List extends \ElementsKit_Lite\Core\Config_List {

	protected $type = 'module';

	protected function set_required_list() {

		$this->required_list = array(
			'dynamic-content' => array(
				'slug'    => 'dynamic-content',
				'package' => 'free',
			),
			'layout-manager' => array(
				'slug'    => 'layout-manager',
				'package' => 'free',
			),
			//            'controls' => [
			//                'slug' => 'controls',
			//                'package' => 'free',
			//            ],
		);
	}

	/**
	 * Dashboard card keys: `description`, `doc` (wpmet.com/doc/<slug>/) and `demo`
	 * (wpmet.com/plugin/elementskit/<slug>/). A full URL also works; '' = no link.
	 * Pro's hooks/register-modules.php replaces whole entries, so repeat them there.
	 */
	protected function set_optional_list() {

		$this->optional_list = apply_filters(
			'elementskit/modules/list',
			array(
				'elementskit-icon-pack' => array(
					'slug'       => 'elementskit-icon-pack',
					'title'      => 'Icon Pack',
					'package'    => 'free', // free, pro, pro-disabled
					//'path' => null,
					//'base_class_name' => null,
					//'live' => null
					// 'attributes' => array( 'new' ),
					'description' => __( 'Add the ElementsKit icon library to every icon control.', 'elementskit-lite' ),
					'doc'         => 'elemenskit-icon-pack',
					'demo'        => 'icon-pack',
				),
				'header-footer' => array(
					'slug'    => 'header-footer',
					'title'   => 'Header Footer',
					'package' => 'free',
					'description' => __( 'Build site-wide headers and footers with Elementor and set where they show.', 'elementskit-lite' ),
					'doc'         => 'header-footer-modules',
					'demo'        => 'header-footer-builder',
				),
				'megamenu' => array(
					'slug'    => 'megamenu',
					'package' => 'free',
					'title'   => 'Mega Menu',
					'description' => __( 'Add rich, multi-column dropdowns to any WordPress menu.', 'elementskit-lite' ),
					'doc'         => 'mega-menu-module',
					'demo'        => 'megamenu',
				),
				'onepage-scroll' => array(
					'slug'    => 'onepage-scroll',
					'package' => 'free',
					'title'   => 'Onepage Scroll',
					'description' => __( 'Snap sections into full-screen slides with dot navigation.', 'elementskit-lite' ),
					'doc'         => 'one-page-scroll',
					'demo'        => 'onepage-scroll',
				),
				'widget-builder' => array(
					'slug'    => 'widget-builder',
					'package' => 'free',
					'title'   => 'Widget Builder',
					'description' => __( 'Create your own Elementor widgets without writing a plugin.', 'elementskit-lite' ),
					'doc'         => 'widget-builder',
					'demo'        => 'widget-builder',
				),
				'parallax' => array(
					'slug'    => 'parallax',
					'package' => 'pro-disabled',
					'title'   => 'Parallax Effects',
					'description' => __( 'Layered scroll and mouse-move motion for backgrounds.', 'elementskit-lite' ),
					'doc'         => 'parallax-effects',
					'demo'        => 'parallax-landing',
				),
				'sticky-content' => array(
					'slug'    => 'sticky-content',
					'package' => 'pro-disabled',
					'title'   => 'Sticky Content',
					'description' => __( 'Pin any section, column or widget while visitors scroll.', 'elementskit-lite' ),
					'doc'         => 'sticky-content-module',
					'demo'        => 'sticky-landing',
				),
				'facebook-messenger' => array(
					'slug'    => 'facebook-messenger',
					'package' => 'pro-disabled',
					'title'   => 'Facebook Messenger',
					'description' => __( 'Add a Facebook Messenger chat button to your site.', 'elementskit-lite' ),
					'doc'         => 'facebook-messenger',
					'demo'        => '', // No live demo page.
				),
				'conditional-content' => array(
					'slug'    => 'conditional-content',
					'package' => 'pro-disabled',
					'title'   => 'Conditional Content',
					'description' => __( 'Show or hide content by device, date, role or login state.', 'elementskit-lite' ),
					'doc'         => 'elementskit-conditional-content-module',
					'demo'        => 'conditional-content',
				),
				'copy-paste-cross-domain' => array(
					'slug'    => 'copy-paste-cross-domain',
					'package' => 'free',
					'title'   => 'Cross-Domain Copy Paste',
					'description' => __( 'Copy sections from one site and paste them into another.', 'elementskit-lite' ),
					'doc'         => 'elementor-cross-domain-copy-paste',
					'demo'        => 'copy-paste',
				),
				'advanced-tooltip' => array(
					'slug'    => 'advanced-tooltip',
					'package' => 'pro-disabled',
					'title'   => 'Advanced Tooltip',
					'description' => __( 'Hover hints for any widget, with position and style options.', 'elementskit-lite' ),
					'doc'         => 'tooltip-in-elementor-elementskit-advanced-tooltip',
					'demo'        => 'advanced-tooltip',
				),
				'pro-form-reset-button' => array(
					'slug'    => 'pro-form-reset-button',
					'package' => 'pro-disabled',
					'title'   => 'Reset Button For Elementor Pro Form',
					'description' => __( 'Add a reset button to Elementor Pro forms.', 'elementskit-lite' ),
					'doc'         => 'elementor-form-reset-button',
					'demo'        => '', // No live demo page.
				),
				'google_sheet_for_elementor_pro_form' => array(
					'slug'    => 'google-sheet-for-elementor-pro-form',
					'package' => 'pro-disabled',
					'title'   => 'Google Sheet For Elementor Pro Form',
					'description' => __( 'Send Elementor Pro form entries to a Google Sheet.', 'elementskit-lite' ),
					'doc'         => 'google-sheets-module',
					'demo'        => '', // No live demo page.
				),
				'masking' => array(
					'slug'    => 'masking',
					'package' => 'pro-disabled',
					'title'   => 'Image Masking',
					'description' => __( 'Clip images and videos to shapes or custom SVGs.', 'elementskit-lite' ),
					'doc'         => 'elementor-image-masking-module',
					'demo'        => 'masking',
				),
				'particles' => array(
					'slug'    => 'particles',
					'package' => 'pro-disabled',
					'title'   => 'Particles',
					'description' => __( 'Animated particle backgrounds for hero sections.', 'elementskit-lite' ),
					'doc'         => 'particles-module',
					'demo'        => 'particles',
				),
				'wrapper-link' => array(
					'slug'    => 'wrapper-link',
					'package' => 'pro-disabled',
					'title'   => 'Wrapper Link',
					'description' => __( 'Make a whole section, column or container clickable.', 'elementskit-lite' ),
					'doc'         => 'wrapper-link',
					'demo'        => 'wrapper-link',
				),
				'glass-morphism' => array(
					'slug'    => 'glass-morphism',
					'package' => 'pro-disabled',
					'title'   => 'Glass Morphism',
					'description' => __( 'Frosted, see-through backgrounds for any element.', 'elementskit-lite' ),
					'doc'         => 'glass-morphism',
					'demo'        => 'glass-morphism',
				),
				'mouse-cursor' => array(
					'slug'              => 'mouse-cursor',
					'package'           => 'pro-disabled',
					'title'             => 'Mouse Cursor',
					'description'       => __( 'Swap the cursor for custom shapes, text or images.', 'elementskit-lite' ),
					'doc'               => 'mouse-cursor',
					'demo'              => 'mouse-cursor',
				),
				'liquid-glass' => [
					'slug'              => 'liquid-glass',
					'package'           => 'pro-disabled',
					'title'             => 'Liquid Glass',
					'attributes'        => array( 'new' ),
					'description'       => __( 'Frosted-glass backgrounds with blur and tint controls.', 'elementskit-lite' ),
					'doc'               => 'liquid-glass',
					'demo'              => 'elementor-liquid-glass',
				],
				'badge' => [
					'slug'              => 'badge',
					'package'           => 'pro-disabled',
					'title'             => 'Global Badge',
					'attributes'        => array( 'new' ),
					'description'       => __( 'Add a ribbon or badge to any element.', 'elementskit-lite' ),
					'doc'               => 'global-badge',
					'demo'              => 'elementor-global-badge',
				],
				'scroll-reveal' => [
					'slug'              => 'scroll-reveal',
					'package'           => 'pro-disabled',
					'title'             => 'Scroll Reveal',
					'attributes'        => array( 'new' ),
					'description'       => __( 'Reveal elements with an animation as they scroll into view.', 'elementskit-lite' ),
					'doc'               => 'scroll-reveal',
					'demo'              => 'scroll-reveal',
				],
				'marquee' => [
					'slug'              => 'marquee',
					'package'           => 'pro-disabled',
					'title'             => 'Marquee (Anything)',
					'attributes'        => array( 'new' ),
					'description'       => __( 'Scroll any content in an endless, looping line.', 'elementskit-lite' ),
					'doc'               => 'marquee-anything',
					'demo'              => 'marquee-anything',
				],
			)
		);
	}
}
