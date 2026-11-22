<?php
/**
 * Wishlist Table design version marker.
 *
 * @package RadiusTheme\SB
 */

namespace RadiusTheme\SB\Elementor\Helper;

use Elementor\Plugin;
use RadiusTheme\SB\Traits\SingletonTrait;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * Marks newly added Wishlist Table widgets with the current design version.
 *
 * Elementor never saves a setting that equals its control default, so widgets
 * saved before the marker existed simply lack it and keep their original
 * design. A widget gets the marker only when it is fresh: just added from the
 * panel (editor hook), or, as a fallback on save, a widget with no settings
 * whose ID the previously saved document did not contain. Copies of existing
 * widgets carry settings, so they keep the design of their source.
 */
class WishlistDesign {
	use SingletonTrait;

	/**
	 * Widget name.
	 */
	const WIDGET = 'rtsb-wishlist';

	/**
	 * Hidden control holding the design version.
	 */
	const SETTING = 'rtsb_wl_design';

	/**
	 * Current design version.
	 */
	const VERSION = 'v2';

	/**
	 * Wrapper class prefix (Elementor prefix_class); the wrapper of a marked
	 * widget gets `rtsb-wl-design-v2`.
	 */
	const CLASS_PREFIX = 'rtsb-wl-design-';

	/**
	 * Class constructor.
	 */
	private function __construct() {
		add_filter( 'elementor/document/save/data', [ $this, 'mark_new_widgets' ], 10, 2 );
		add_action( 'elementor/editor/after_enqueue_scripts', [ $this, 'editor_script' ] );
	}

	/**
	 * Marks fresh Wishlist Table widgets in the data being saved.
	 *
	 * @param array  $data     Document data being saved.
	 * @param object $document Elementor document.
	 *
	 * @return array
	 */
	public function mark_new_widgets( $data, $document ) {
		if ( empty( $data['elements'] ) || ! is_array( $data['elements'] ) || ! is_object( $document ) ) {
			return $data;
		}

		$known = [];

		$this->collect_ids( $this->saved_elements( $document ), $known );

		// An autosave starts from the published document; its widgets are not new.
		if ( method_exists( $document, 'is_autosave' ) && $document->is_autosave() && method_exists( $document, 'get_main_id' ) ) {
			$main = Plugin::$instance->documents->get( $document->get_main_id() );

			if ( $main ) {
				$this->collect_ids( $this->saved_elements( $main ), $known );
			}
		}

		$data['elements'] = $this->mark( $data['elements'], $known );

		return $data;
	}

	/**
	 * Adds the editor hook that marks a widget the moment it is added.
	 *
	 * @return void
	 */
	public function editor_script() {
		$script = sprintf(
			'(function($){$(window).on("elementor:init",function(){if(!window.$e||!$e.hooks||!$e.modules||!$e.modules.hookData){return;}class RtsbWishlistDesign extends $e.modules.hookData.After{getCommand(){return"document/elements/create";}getId(){return"rtsb-wishlist-design-marker";}getConditions(args){var m=args&&args.model;return!!m&&%1$s===m.widgetType&&(!m.settings||!Object.keys(m.settings).length);}apply(args,result){(Array.isArray(result)?result:[result]).forEach(function(c){if(c){$e.run("document/elements/settings",{container:c,settings:{%2$s:%3$s},options:{external:true}});}});}}$e.hooks.registerDataAfter(new RtsbWishlistDesign());});})(jQuery);',
			wp_json_encode( self::WIDGET ),
			self::SETTING,
			wp_json_encode( self::VERSION )
		);

		wp_add_inline_script( 'rtsb-editor-script', $script );
	}

	/**
	 * Previously saved elements of a document.
	 *
	 * @param object $document Elementor document.
	 *
	 * @return array
	 */
	private function saved_elements( $document ) {
		$elements = method_exists( $document, 'get_elements_data' ) ? $document->get_elements_data() : [];

		return is_array( $elements ) ? $elements : [];
	}

	/**
	 * Collects element IDs.
	 *
	 * @param array $elements Elements.
	 * @param array $ids      Collected IDs (by reference).
	 *
	 * @return void
	 */
	private function collect_ids( array $elements, array &$ids ) {
		foreach ( $elements as $element ) {
			if ( ! empty( $element['id'] ) ) {
				$ids[ $element['id'] ] = true;
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$this->collect_ids( $element['elements'], $ids );
			}
		}
	}

	/**
	 * Adds the marker to fresh Wishlist Table widgets.
	 *
	 * @param array $elements Elements.
	 * @param array $known    IDs present in the saved document.
	 *
	 * @return array
	 */
	private function mark( array $elements, array $known ) {
		foreach ( $elements as $index => $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}

			$is_wishlist = isset( $element['widgetType'] ) && self::WIDGET === $element['widgetType'];

			if ( $is_wishlist && ! empty( $element['id'] ) && ! isset( $known[ $element['id'] ] ) && empty( $element['settings'] ) ) {
				$elements[ $index ]['settings'] = [ self::SETTING => self::VERSION ];
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$elements[ $index ]['elements'] = $this->mark( $element['elements'], $known );
			}
		}

		return $elements;
	}
}
