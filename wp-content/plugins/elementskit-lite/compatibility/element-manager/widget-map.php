<?php
namespace ElementsKit_Lite\Compatibility\Element_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Maps ElementsKit dashboard widget keys to the names Elementor registers them under.
 *
 * The two rarely match by a simple prefix rule ('tab' is `elementskit-simple-tab`,
 * 'advanced-tab' is `elementskit-tab`, 'nav-menu' is `ekit-nav-menu` ...), so the name is
 * read from each widget's own handler class, which is what the widget returns from get_name().
 */
class Widget_Map {

	/**
	 * @var array|null slug => Elementor widget name.
	 */
	private static $map = null;

	/**
	 * Get the slug => Elementor name map for every widget that can be toggled.
	 *
	 * Widgets whose files are not loaded (for example Pro widgets while Pro is inactive,
	 * which are listed as `pro-disabled`) are left out, so nothing ever touches them.
	 *
	 * @return array
	 */
	public static function get() {
		if ( null !== self::$map ) {
			return self::$map;
		}

		$map = array();

		foreach ( \ElementsKit_Lite\Config\Widget_List::instance()->get_list( 'full' ) as $slug => $config ) {
			if ( isset( $config['package'] ) && 'pro-disabled' === $config['package'] ) {
				continue;
			}

			$name = self::resolve_name( $slug, $config );

			if ( $name ) {
				$map[ $slug ] = $name;
			}
		}

		// The handler classes are included while ElementsKit boots. Before that the map would be
		// incomplete, so only remember it once WordPress has finished loading.
		if ( did_action( 'init' ) ) {
			self::$map = $map;
		}

		return $map;
	}

	/**
	 * Get the Elementor widget name => slug map.
	 *
	 * @return array
	 */
	public static function get_flipped() {
		return array_flip( self::get() );
	}

	private static function resolve_name( $slug, $config ) {
		$base_class = isset( $config['base_class_name'] )
			? $config['base_class_name']
			: '\Elementor\ElementsKit_Widget_' . \ElementsKit_Lite\Utils::make_classname( $slug );

		$handler = $base_class . '_Handler';

		if ( ! class_exists( $handler ) || ! method_exists( $handler, 'get_name' ) ) {
			return '';
		}

		try {
			$method = new \ReflectionMethod( $handler, 'get_name' );

			if ( ! $method->isStatic() || ! $method->isPublic() ) {
				return '';
			}

			$name = $handler::get_name();
		} catch ( \Throwable $e ) {
			return '';
		}

		return is_string( $name ) ? $name : '';
	}
}
