<?php
/**
 * Registers MetForm's icon collections with WordPress's Icon API.
 *
 * @package MetForm
 * @subpackage FormBuilder
 * @since 4.3.0
 */

namespace MetForm\Core\FormBuilder\Icons;

use MetForm\Traits\Singleton;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Font Awesome and `metform-custom` icon collections and the
 * custom icons. Font Awesome icons themselves are registered on demand (see
 * {@see Font_Awesome_Icons}), not here, except for core's icon REST routes
 * ({@see register_icons_for_icon_routes()}). Core's own `core` collection (WordPress's
 * built-in icon set) and its icons are already registered by
 * `_wp_register_default_icon_collections()` / `_wp_register_default_icons()`
 * on `init` at priority `0`; this class runs at the default priority so it
 * registers after core, without needing to depend on it.
 * On older WordPress versions, registration is skipped and bundled icons
 * continue rendering directly from MetForm's JSON library.
 *
 * @since 4.3.0
 * @since 4.4.0 Registers bundled Font Awesome icons with the native API.
 */
class Icon_Registry {
	use Singleton;

	/**
	 * Registers the icon collection hook.
	 *
	 * @since 4.3.0
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'init', array( $this, 'register_collections_and_icons' ) );
		// After Icon_Rest_Cache::serve_cached() (priority 10), so a cache hit skips registration.
		add_filter( 'rest_dispatch_request', array( $this, 'register_icons_for_icon_routes' ), 20, 3 );
	}

	/**
	 * Registers MetForm's icon collections and their icons.
	 *
	 * @since 4.3.0
	 *
	 * @return void
	 */
	public function register_collections_and_icons(): void {
		if ( ! Icon_Api_Compat::is_available() ) {
			return;
		}

		// Collection only. Font Awesome icons are registered on demand: one at
		// a time by Icon_Resolver, or all at once for core's icon REST routes
		// (see register_icons_for_icon_routes()).
		Font_Awesome_Icons::register_collection();

		wp_register_icon_collection(
			'metform-custom',
			array(
				'label'       => __( 'Custom Icons', 'metform' ),
				'description' => __( 'Custom SVG icons uploaded by the user.', 'metform' ),
			)
		);

		Custom_Icons::register_all();
	}

	/**
	 * Registers the Font Awesome icons one of core's icon REST routes is
	 * about to read, right before the route's controller runs.
	 *
	 * - `/wp/v2/icons/metform-font-awesome/<name>`: only that icon.
	 * - `/wp/v2/icons/<other collection>/<name>`: nothing.
	 * - `/wp/v2/icons?collection=<other collection>` (e.g. the icon picker's
	 *   WordPress and Custom tabs): nothing.
	 * - Any other list or collections request: every icon.
	 *
	 * Skipped entirely when an earlier filter already produced a response
	 * (an Icon_Rest_Cache hit).
	 *
	 * @since 4.4.1
	 *
	 * @param mixed           $dispatch_result Null, or a response set by an earlier filter.
	 * @param WP_REST_Request $request         Current request.
	 * @param string          $route           Matched route pattern.
	 * @return mixed The unchanged `$dispatch_result`.
	 */
	public function register_icons_for_icon_routes( $dispatch_result, $request, $route ) {
		if (
			null !== $dispatch_result
			|| ! Icon_Api_Compat::is_available()
			|| ! $request instanceof WP_REST_Request
			|| ! preg_match( Icon_Rest_Cache::ROUTE_PATTERN, (string) $route )
		) {
			return $dispatch_result;
		}

		// A single icon: `/wp/v2/icons/<collection>/<name>`.
		$single_prefix = '/wp/v2/icons/';
		$path          = (string) $request->get_route();
		if ( 0 === strpos( $path, $single_prefix ) ) {
			$fa_prefix = Font_Awesome_Icons::COLLECTION . '/';
			$name      = substr( $path, strlen( $single_prefix ) );
			if ( 0 === strpos( $name, $fa_prefix ) ) {
				Font_Awesome_Icons::register_one( substr( $name, strlen( $fa_prefix ) ) );
			}
			return $dispatch_result;
		}

		// A list (`/wp/v2/icons`) or the collections routes: only a list scoped
		// to a different collection can skip Font Awesome.
		$collection = $request->get_param( 'collection' );
		if ( ! is_string( $collection ) || '' === $collection || Font_Awesome_Icons::COLLECTION === $collection ) {
			Font_Awesome_Icons::register_all();
		}

		return $dispatch_result;
	}
}
