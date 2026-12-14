<?php
/**
 * Registers Font Awesome with WordPress's native Icon API.
 *
 * @package MetForm
 * @subpackage FormBuilder
 * @since 4.4.0
 */

namespace MetForm\Core\FormBuilder\Icons;

use WP_Icon_Collections_Registry;
use WP_Icons_Registry;

defined( 'ABSPATH' ) || exit;

/**
 * Exposes the bundled Font Awesome library as a native icon collection.
 *
 * Icons are registered on demand rather than all at once on every request:
 * registering an icon with `content` makes core sanitize it with `wp_kses()`
 * immediately, which for ~1,600 icons costs ~100 ms per request. Instead:
 *
 * - every request registers only the collection ({@see register_collection()});
 * - {@see Icon_Resolver} registers each icon right before rendering it
 *   ({@see register_one()});
 * - core's icon REST routes get every icon ({@see register_all()}), via
 *   {@see Icon_Registry::register_icons_for_icon_routes()}.
 *
 * Icons are registered with the same label and content as before, so
 * `wp_get_icon()` output is unchanged.
 *
 * @since 4.4.0
 * @since 4.4.1 Icons are registered on demand.
 */
class Font_Awesome_Icons {

	/**
	 * Native WordPress icon collection slug.
	 *
	 * @var string
	 */
	public const COLLECTION = 'metform-font-awesome';

	/**
	 * Whether every icon has been registered during this request.
	 *
	 * @since 4.4.1
	 * @var bool
	 */
	private static $all_registered = false;

	/**
	 * Registers the Font Awesome collection only, without any icons.
	 *
	 * Cheap, and safe to call more than once per request.
	 *
	 * @since 4.4.1
	 *
	 * @return bool Whether the collection is registered afterwards.
	 */
	public static function register_collection(): bool {
		if ( ! Icon_Api_Compat::is_available() ) {
			return false;
		}

		if ( WP_Icon_Collections_Registry::get_instance()->is_registered( self::COLLECTION ) ) {
			return true;
		}

		return (bool) wp_register_icon_collection(
			self::COLLECTION,
			array(
				'label'       => __( 'Font Awesome', 'metform' ),
				'description' => __( 'Font Awesome icons bundled with MetForm.', 'metform' ),
			)
		);
	}

	/**
	 * Registers one bundled icon, unless it is already registered.
	 *
	 * Called right before an icon is rendered, so only icons that are
	 * actually shown pay for core's `wp_kses()` sanitizing.
	 *
	 * @since 4.4.1
	 *
	 * @param string $key Icon key, such as `fas-star`.
	 * @return bool Whether the icon is registered afterwards.
	 */
	public static function register_one( string $key ): bool {
		if ( ! self::register_collection() ) {
			return false;
		}

		$name = self::qualified_name( $key );
		if ( WP_Icons_Registry::get_instance()->is_registered( $name ) ) {
			return true;
		}

		$icon = Icon_Library::get( $key );
		if ( null === $icon ) {
			return false;
		}

		$content = Icon_Library::render( $key );
		if ( '' === $content ) {
			return false;
		}

		return (bool) wp_register_icon(
			$name,
			array(
				'label'   => (string) $icon['label'],
				'content' => $content,
			)
		);
	}

	/**
	 * Registers every bundled Font Awesome icon.
	 *
	 * Expensive (~100 ms for the full library): only for requests that list
	 * the whole collection, i.e. core's icon REST routes.
	 *
	 * The existing `fas-*`, `far-*`, and `fab-*` keys are used as icon names,
	 * so saved Form Builder values remain stable across the API migration.
	 *
	 * @since 4.4.0
	 * @since 4.4.1 Skips icons that are already registered; runs once per request.
	 *
	 * @return void
	 */
	public static function register_all(): void {
		if ( self::$all_registered || ! self::register_collection() ) {
			return;
		}

		foreach ( array_keys( Icon_Library::get_library_icons() ) as $key ) {
			self::register_one( (string) $key );
		}

		self::$all_registered = true;
	}

	/**
	 * Converts a stored Font Awesome key to its native qualified icon name.
	 *
	 * @param string $key Stored icon key, such as `fas-star`.
	 * @return string
	 */
	public static function qualified_name( string $key ): string {
		return self::COLLECTION . '/' . sanitize_key( $key );
	}
}
