<?php
namespace ElementsKit_Lite\Compatibility\Element_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps ElementsKit's widget switches and Elementor's Element Manager in step.
 *
 * Elementor stores the widgets it should not register in `elementor_disabled_elements`
 * (a flat list of widget names). ElementsKit stores a status per widget in
 * `elementskit_options['widget_list']`. Turning a widget off on either screen turns it off
 * on the other one too.
 *
 * Each direction only mirrors the widgets whose state actually changed in that save, so a
 * save on one screen never undoes something the user did on the other screen.
 */
class Init {

	const ELEMENTOR_OPTION = 'elementor_disabled_elements';

	const ELEMENTSKIT_OPTION = 'elementskit_options';

	/**
	 * Bumped whenever the one-time reconcile has to run again.
	 */
	const SYNC_VERSION = '2';

	const SYNC_VERSION_OPTION = 'elementskit_element_manager_sync';

	/**
	 * Set while this class writes an option, so the write does not echo back.
	 *
	 * @var bool
	 */
	private static $syncing = false;

	public function __construct() {
		// Elementor > Element Manager saved. add_option_* covers the very first save.
		add_action( 'update_option_' . self::ELEMENTOR_OPTION, array( $this, 'on_elementor_update' ), 10, 2 );
		add_action( 'add_option_' . self::ELEMENTOR_OPTION, array( $this, 'on_elementor_add' ), 10, 2 );

		// ElementsKit dashboard (or anything else) saved the widget list.
		add_action( 'update_option_' . self::ELEMENTSKIT_OPTION, array( $this, 'on_elementskit_update' ), 10, 2 );
		add_action( 'add_option_' . self::ELEMENTSKIT_OPTION, array( $this, 'on_elementskit_add' ), 10, 2 );

		// Bring sites that were already out of step back together once.
		add_action( 'admin_init', array( $this, 'maybe_reconcile' ) );
	}

	public function on_elementor_update( $old_value, $new_value ) {
		$this->sync_from_elementor( (array) $old_value, (array) $new_value );
	}

	public function on_elementor_add( $option, $value ) {
		$this->sync_from_elementor( array(), (array) $value );
	}

	public function on_elementskit_update( $old_value, $new_value ) {
		$this->sync_from_elementskit( self::get_statuses( $old_value ), self::get_statuses( $new_value ) );
	}

	public function on_elementskit_add( $option, $value ) {
		$this->sync_from_elementskit( array(), self::get_statuses( $value ) );
	}

	/**
	 * Mirror Element Manager changes into the ElementsKit widget list.
	 */
	private function sync_from_elementor( array $old_disabled, array $new_disabled ) {
		if ( self::$syncing ) {
			return;
		}

		$slugs = Widget_Map::get_flipped();

		if ( empty( $slugs ) ) {
			return;
		}

		$old_disabled = array_map( 'strval', $old_disabled );
		$new_disabled = array_map( 'strval', $new_disabled );
		$changes      = array();

		foreach ( array_diff( $new_disabled, $old_disabled ) as $name ) {
			if ( isset( $slugs[ $name ] ) ) {
				$changes[ $slugs[ $name ] ] = 'inactive';
			}
		}

		foreach ( array_diff( $old_disabled, $new_disabled ) as $name ) {
			if ( isset( $slugs[ $name ] ) ) {
				$changes[ $slugs[ $name ] ] = 'active';
			}
		}

		if ( $changes ) {
			self::write_elementskit_statuses( $changes );
		}
	}

	/**
	 * Mirror ElementsKit widget switches into Elementor's disabled list.
	 */
	private function sync_from_elementskit( array $old_statuses, array $new_statuses ) {
		if ( self::$syncing ) {
			return;
		}

		$changes = array();

		foreach ( Widget_Map::get() as $slug => $name ) {
			// A widget missing from the new list was not part of this save; leave it alone.
			if ( ! isset( $new_statuses[ $slug ] ) ) {
				continue;
			}

			$old = isset( $old_statuses[ $slug ] ) ? $old_statuses[ $slug ] : 'active';

			if ( $old !== $new_statuses[ $slug ] ) {
				$changes[ $name ] = $new_statuses[ $slug ];
			}
		}

		if ( $changes ) {
			self::write_elementor_statuses( $changes );
		}
	}

	/**
	 * One-time pass for sites where the two lists already disagree.
	 *
	 * A widget turned off on either side ends up off on both. Nothing is turned back on.
	 */
	public function maybe_reconcile() {
		if ( get_option( self::SYNC_VERSION_OPTION ) === self::SYNC_VERSION ) {
			return;
		}

		$map = Widget_Map::get();

		if ( empty( $map ) ) {
			return;
		}

		$elementor_disabled = array_map( 'strval', (array) get_option( self::ELEMENTOR_OPTION, array() ) );
		$ekit_statuses      = self::get_statuses( get_option( self::ELEMENTSKIT_OPTION, array() ) );
		$ekit_changes       = array();
		$elementor_changes  = array();

		foreach ( $map as $slug => $name ) {
			$off_in_ekit      = isset( $ekit_statuses[ $slug ] ) && 'inactive' === $ekit_statuses[ $slug ];
			$off_in_elementor = in_array( $name, $elementor_disabled, true );

			if ( $off_in_ekit && ! $off_in_elementor ) {
				$elementor_changes[ $name ] = 'inactive';
			} elseif ( $off_in_elementor && ! $off_in_ekit ) {
				$ekit_changes[ $slug ] = 'inactive';
			}
		}

		if ( $ekit_changes ) {
			self::write_elementskit_statuses( $ekit_changes );
		}

		if ( $elementor_changes ) {
			self::write_elementor_statuses( $elementor_changes );
		}

		update_option( self::SYNC_VERSION_OPTION, self::SYNC_VERSION, false );
	}

	/**
	 * Read slug => status from a saved elementskit_options value.
	 *
	 * @param mixed $options
	 * @return array
	 */
	public static function get_statuses( $options ) {
		$statuses = array();

		if ( ! is_array( $options ) || empty( $options['widget_list'] ) || ! is_array( $options['widget_list'] ) ) {
			return $statuses;
		}

		foreach ( $options['widget_list'] as $slug => $widget ) {
			if ( is_array( $widget ) && isset( $widget['status'] ) ) {
				$statuses[ $slug ] = 'inactive' === $widget['status'] ? 'inactive' : 'active';
			}
		}

		return $statuses;
	}

	/**
	 * @param array $changes slug => 'active'|'inactive'
	 */
	private static function write_elementskit_statuses( array $changes ) {
		$options = get_option( self::ELEMENTSKIT_OPTION, array() );
		$options = is_array( $options ) ? $options : array();
		$list    = ( isset( $options['widget_list'] ) && is_array( $options['widget_list'] ) ) ? $options['widget_list'] : array();
		$full    = \ElementsKit_Lite\Config\Widget_List::instance()->get_list( 'full' );
		$changed = false;

		foreach ( $changes as $slug => $status ) {
			if ( ! isset( $list[ $slug ] ) || ! is_array( $list[ $slug ] ) ) {
				// The dashboard was never saved: start this entry from the widget's config.
				if ( ! isset( $full[ $slug ] ) ) {
					continue;
				}

				$list[ $slug ] = $full[ $slug ];
			}

			if ( ! isset( $list[ $slug ]['status'] ) || $list[ $slug ]['status'] !== $status ) {
				$list[ $slug ]['status'] = $status;
				$changed                 = true;
			}
		}

		if ( ! $changed ) {
			return;
		}

		$options['widget_list'] = $list;

		self::$syncing = true;
		update_option( self::ELEMENTSKIT_OPTION, $options );
		self::$syncing = false;
	}

	/**
	 * @param array $changes Elementor widget name => 'active'|'inactive'
	 */
	private static function write_elementor_statuses( array $changes ) {
		$original = array_values( array_map( 'strval', (array) get_option( self::ELEMENTOR_OPTION, array() ) ) );
		$disabled = $original;

		foreach ( $changes as $name => $status ) {
			if ( 'inactive' === $status ) {
				$disabled[] = $name;
			} else {
				$disabled = array_diff( $disabled, array( $name ) );
			}
		}

		$disabled = array_values( array_unique( $disabled ) );

		if ( $disabled === $original ) {
			return;
		}

		self::$syncing = true;
		update_option( self::ELEMENTOR_OPTION, $disabled );
		self::$syncing = false;
	}
}
