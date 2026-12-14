<?php
namespace ElementsKit_Lite\Libs\Framework\Classes;

use ElementsKit_Lite\Compatibility\Element_Manager\Widget_Map;

defined( 'ABSPATH' ) || exit;

/**
 * Finds which ElementsKit widgets are placed anywhere on the site.
 *
 * Elementor's own "Scan Element Usage" only reads published/private posts of public post
 * types, so it misses drafts, Mega Menu content, Widget Area content and Header/Footer
 * templates. This scan reads `_elementor_data` from every post that is not trashed, an
 * auto-draft or a revision.
 */
class Widget_Usage {

	const OPTION = 'elementskit_widget_usage';

	const BATCH_SIZE = 200;

	/**
	 * How many post ids to remember per widget (the total is kept separately).
	 */
	const POSTS_PER_WIDGET = 100;

	/**
	 * How many of those posts the dashboard gets up front. The "Used in" list loads the
	 * rest in pages of POSTS_PAGE while it is scrolled.
	 */
	const POSTS_SHOWN = 5;

	const POSTS_PAGE = 10;

	/**
	 * Post types listed with a template icon instead of a page icon.
	 */
	const TEMPLATE_TYPES = array( 'elementor_library', 'elementskit_template', 'elementskit_content', 'elementskit_widget' );

	/**
	 * Hidden content of a Widget Area (Tabs, Accordion, ...): `dynamic-content-widget-{key}-{index}`,
	 * see Widget_Area_Utils::parse(). {index} is a number or a repeater item's _id. Never listed:
	 * its widgets count on the post that renders it.
	 */
	const WIDGET_AREA_SLUG = '/^dynamic-content-widget-(.+)-[^-]+$/';

	/**
	 * Mega Menu content of a nav menu item: `dynamic-content-megamenu-menuitem{ID}`. Listed on its own.
	 */
	const MEGA_MENU_SLUG = '/^dynamic-content-megamenu-menuitem(\d+)$/';

	public function __construct() {
		add_action( 'wp_ajax_ekit_widget_usage_scan', array( $this, 'ajax_scan' ) );
		add_action( 'wp_ajax_ekit_widget_usage_posts', array( $this, 'ajax_posts' ) );
	}

	/**
	 * Next page of the "Used in" list for one widget, from the last saved scan.
	 */
	public function ajax_posts() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You do not have permission to do this.', 'elementskit-lite' ) ), 403 );
		}

		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nonce'] ) ), 'ajax-nonce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Your session expired. Reload the page and try again.', 'elementskit-lite' ) ), 403 );
		}

		$slug   = isset( $_POST['widget'] ) ? sanitize_key( wp_unslash( $_POST['widget'] ) ) : '';
		$offset = isset( $_POST['offset'] ) ? max( 0, (int) $_POST['offset'] ) : 0;
		$data   = self::get_saved();
		$ids    = ( $data && isset( $data['widgets'][ $slug ]['posts'] ) ) ? (array) $data['widgets'][ $slug ]['posts'] : array();

		wp_send_json_success(
			array(
				'posts' => self::describe_posts( array_slice( $ids, $offset, self::POSTS_PAGE ) ),
				'next'  => $offset + self::POSTS_PAGE < count( $ids ) ? $offset + self::POSTS_PAGE : 0,
			)
		);
	}

	/**
	 * Title, type label, page/template kind and Elementor edit link for each post that still exists.
	 *
	 * @param int[] $ids
	 * @return array
	 */
	public static function describe_posts( $ids ) {
		$posts = array();

		foreach ( $ids as $post_id ) {
			$post = get_post( $post_id );

			if ( ! $post ) {
				continue;
			}

			$type = get_post_type_object( $post->post_type );

			// Post type no longer registered (its plugin is off): an edit_post check on it logs a notice.
			if ( ! $type ) {
				continue;
			}

			// Widget Area content, from a scan saved before it was folded into its parent.
			if ( 'elementskit_content' === $post->post_type && preg_match( self::WIDGET_AREA_SLUG, $post->post_name ) ) {
				continue;
			}

			$title      = get_the_title( $post );
			$type_label = $type->labels->singular_name;
			$mega_menu  = self::describe_mega_menu( $post );

			if ( $mega_menu ) {
				list( $title, $type_label ) = $mega_menu;
			}

			$posts[] = array(
				'title'  => '' !== $title ? html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) : __( '(no title)', 'elementskit-lite' ),
				'type'   => $type_label,
				'kind'   => in_array( $post->post_type, self::TEMPLATE_TYPES, true ) ? 'template' : 'page',
				'status' => 'publish' === $post->post_status ? '' : $post->post_status,
				'url'    => current_user_can( 'edit_post', $post->ID ) ? admin_url( 'post.php?post=' . $post->ID . '&action=elementor' ) : '',
			);
		}

		return $posts;
	}

	/**
	 * "Mega Menu – {menu item}" and the menu's name for a Mega Menu content post.
	 *
	 * @param \WP_Post $post
	 * @return array|null [ title, type label ], or null for any other post.
	 */
	private static function describe_mega_menu( $post ) {
		if ( 'elementskit_content' !== $post->post_type || ! preg_match( self::MEGA_MENU_SLUG, $post->post_name, $match ) ) {
			return null;
		}

		$item = get_post( (int) $match[1] );

		if ( ! $item || 'nav_menu_item' !== $item->post_type ) {
			return null;
		}

		// The label shown in the menu; falls back to the linked page's title when the item has none.
		$item  = wp_setup_nav_menu_item( $item );
		$menus = wp_get_object_terms( $item->ID, 'nav_menu' );
		$menu  = ( ! is_wp_error( $menus ) && ! empty( $menus ) ) ? $menus[0]->name : '';

		return array(
			/* translators: %s: nav menu item label. */
			sprintf( __( 'Mega Menu – %s', 'elementskit-lite' ), wp_strip_all_tags( $item->title ) ),
			'' !== $menu ? $menu : __( 'Mega Menu', 'elementskit-lite' ),
		);
	}

	public function ajax_scan() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'You do not have permission to do this.', 'elementskit-lite' ) ), 403 );
		}

		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['nonce'] ) ), 'ajax-nonce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Your session expired. Reload the page and try again.', 'elementskit-lite' ) ), 403 );
		}

		$data = self::scan();

		update_option( self::OPTION, $data, false );

		wp_send_json_success( self::for_dashboard( $data ) );
	}

	/**
	 * Count every ElementsKit widget instance on the site.
	 *
	 * Widget Area content (`dynamic-content-widget-{key}-{index}`) is not a place of its own:
	 * its widgets count on every post that renders it, i.e. whose `_elementor_data` holds the
	 * Widget Area widget (element id `{key}`, or a saved value `{key}***{time}`). Widget Areas
	 * nested inside Widget Area content are followed down to that post. Content that no post
	 * renders any more (its widget was deleted) is not counted. Mega Menu content and
	 * Header/Footer templates stay entries of their own.
	 *
	 * count:      widget instances, inner content included (once per post that renders it).
	 * post_count: pages, templates and Mega Menus that hold the widget, directly or inside a Widget Area.
	 *
	 * @return array { time: int, scanned: int, widgets: { slug: { count, post_count, posts[] } } }
	 */
	public static function scan() {
		global $wpdb;

		$slugs   = Widget_Map::get_flipped();
		$scanned = 0;
		$last_id = 0;

		// Registered post types only: posts left behind by an inactive plugin are not real usage.
		$types    = array_diff( get_post_types(), array( 'revision' ) );
		$types_in = "'" . implode( "','", array_map( 'esc_sql', $types ) ) . "'";

		$hidden = self::hidden_content_posts();
		// Widget Area key => true, to tell its references apart from every other element id.
		$area_keys = array_fill_keys( array_values( $hidden['areas'] ), true );

		// post id => slug => instances, for listed posts.
		$own = array();
		// post id => Widget Area keys it renders, for listed posts.
		$refs = array();
		// Widget Area key => slug => instances, summed over that key's content posts (one per tab).
		$area_counts = array();
		// Widget Area key => keys rendered inside its content.
		$area_refs = array();

		do {
			// Pick the meta rows first and read their JSON in a second query. Selecting meta_value in
			// the join makes MySQL load the JSON of every revision before throwing it away, which is
			// seconds of work on a site with many revisions.
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- One-off admin scan; $types_in is escaped with esc_sql().
			$meta_ids = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT pm.meta_id
					FROM {$wpdb->postmeta} pm
					INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
					WHERE pm.meta_key = '_elementor_data'
						AND pm.meta_id > %d
						AND p.post_type IN ( {$types_in} )
						AND p.post_status NOT IN ( 'trash', 'auto-draft', 'inherit' )
					ORDER BY pm.meta_id ASC
					LIMIT %d",
					$last_id,
					self::BATCH_SIZE
				)
			);

			if ( empty( $meta_ids ) ) {
				break;
			}

			$last_id = (int) end( $meta_ids );
			$in      = implode( ',', array_map( 'absint', $meta_ids ) );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $in is a list of integers.
			$rows = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_id IN ( {$in} )" );

			foreach ( $rows as $row ) {
				$scanned++;
				$post_id = (int) $row->post_id;

				// Mega Menu content of a deleted menu item: nothing renders it.
				if ( isset( $hidden['orphan_menus'][ $post_id ] ) ) {
					continue;
				}

				if ( empty( $row->meta_value ) || false === strpos( $row->meta_value, 'widgetType' ) ) {
					continue;
				}

				if ( ! preg_match_all( '/"widgetType"\s*:\s*"([^"\\\\]+)"/', $row->meta_value, $matches ) ) {
					continue;
				}

				$counts = array();

				foreach ( array_count_values( $matches[1] ) as $name => $count ) {
					if ( isset( $slugs[ $name ] ) ) {
						$slug            = $slugs[ $name ];
						$counts[ $slug ] = ( isset( $counts[ $slug ] ) ? $counts[ $slug ] : 0 ) + $count;
					}
				}

				$keys = $area_keys ? self::area_keys_in( $row->meta_value, $area_keys ) : array();

				if ( isset( $hidden['areas'][ $post_id ] ) ) {
					$key = $hidden['areas'][ $post_id ];

					foreach ( $counts as $slug => $count ) {
						$area_counts[ $key ][ $slug ] = ( isset( $area_counts[ $key ][ $slug ] ) ? $area_counts[ $key ][ $slug ] : 0 ) + $count;
					}

					foreach ( $keys as $ref ) {
						$area_refs[ $key ][ $ref ] = true;
					}

					continue;
				}

				if ( $counts ) {
					$own[ $post_id ] = $counts;
				}

				if ( $keys ) {
					$refs[ $post_id ] = $keys;
				}
			}
		} while ( count( $meta_ids ) === self::BATCH_SIZE );

		// Pass 2: add the Widget Area content each listed post renders, nested areas included.
		$widgets = array();

		foreach ( array_unique( array_merge( array_keys( $own ), array_keys( $refs ) ) ) as $post_id ) {
			$counts = isset( $own[ $post_id ] ) ? $own[ $post_id ] : array();
			$queue  = isset( $refs[ $post_id ] ) ? $refs[ $post_id ] : array();
			$seen   = array();

			while ( $queue ) {
				$key = array_pop( $queue );

				// Each content counts once per post, however often it is referenced, and loops end here.
				if ( isset( $seen[ $key ] ) ) {
					continue;
				}

				$seen[ $key ] = true;

				if ( isset( $area_counts[ $key ] ) ) {
					foreach ( $area_counts[ $key ] as $slug => $count ) {
						$counts[ $slug ] = ( isset( $counts[ $slug ] ) ? $counts[ $slug ] : 0 ) + $count;
					}
				}

				if ( isset( $area_refs[ $key ] ) ) {
					$queue = array_merge( $queue, array_keys( $area_refs[ $key ] ) );
				}
			}

			foreach ( $counts as $slug => $count ) {
				if ( ! isset( $widgets[ $slug ] ) ) {
					$widgets[ $slug ] = array(
						'count'      => 0,
						'post_count' => 0,
						'posts'      => array(),
					);
				}

				$widgets[ $slug ]['count'] += $count;
				$widgets[ $slug ]['post_count']++;

				if ( count( $widgets[ $slug ]['posts'] ) < self::POSTS_PER_WIDGET ) {
					$widgets[ $slug ]['posts'][] = (int) $post_id;
				}
			}
		}

		return array(
			'time'    => time(),
			'scanned' => $scanned,
			'widgets' => $widgets,
		);
	}

	/**
	 * The hidden `elementskit_content` posts the scan treats specially.
	 *
	 * @return array {
	 *     areas:        post id => Widget Area key, for `dynamic-content-widget-*` posts.
	 *     orphan_menus: post id => true, for Mega Menu content whose menu item is gone.
	 * }
	 */
	private static function hidden_content_posts() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One-off admin scan.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_name FROM {$wpdb->posts} WHERE post_type = %s AND post_name LIKE %s",
				'elementskit_content',
				$wpdb->esc_like( 'dynamic-content-' ) . '%'
			)
		);

		$areas = array();
		$menus = array();

		foreach ( $rows as $row ) {
			if ( preg_match( self::WIDGET_AREA_SLUG, $row->post_name, $match ) ) {
				$areas[ (int) $row->ID ] = $match[1];
			} elseif ( preg_match( self::MEGA_MENU_SLUG, $row->post_name, $match ) ) {
				$menus[ (int) $row->ID ] = (int) $match[1];
			}
		}

		$orphan_menus = array();

		if ( $menus ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- A list of integers.
			$items = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'nav_menu_item' AND ID IN ( " . implode( ',', array_unique( $menus ) ) . ' )' );
			$items = array_fill_keys( array_map( 'intval', $items ), true );

			foreach ( $menus as $post_id => $item_id ) {
				if ( ! isset( $items[ $item_id ] ) ) {
					$orphan_menus[ $post_id ] = true;
				}
			}
		}

		return array(
			'areas'        => $areas,
			'orphan_menus' => $orphan_menus,
		);
	}

	/**
	 * Widget Area keys an `_elementor_data` JSON renders: element ids (a Widget Area with no
	 * saved value uses its widget's id) and saved values `{key}***{time}`.
	 *
	 * @param string $json
	 * @param array  $area_keys Known keys, as keys.
	 * @return string[]
	 */
	private static function area_keys_in( $json, $area_keys ) {
		$found = array();

		if ( preg_match_all( '/"id"\s*:\s*"([^"\\\\]+)"/', $json, $ids ) ) {
			$found = $ids[1];
		}

		if ( false !== strpos( $json, '***' ) && preg_match_all( '/"([^"\\\\*]+)\*\*\*/', $json, $values ) ) {
			$found = array_merge( $found, $values[1] );
		}

		$keys = array();

		foreach ( $found as $key ) {
			// Post slugs are lower case (sanitize_title in Widget_Area_Utils::parse()).
			$key = strtolower( $key );

			if ( isset( $area_keys[ $key ] ) ) {
				$keys[ $key ] = $key;
			}
		}

		return array_values( $keys );
	}

	/**
	 * Get the last scan result.
	 *
	 * @return array|null
	 */
	public static function get_saved() {
		$data = get_option( self::OPTION );

		return ( is_array( $data ) && isset( $data['time'], $data['widgets'] ) ) ? $data : null;
	}

	/**
	 * Shape a scan for the dashboard script. Titles and links are read fresh every time,
	 * and posts deleted since the scan are dropped from the list.
	 *
	 * @param array|null $data
	 * @return array|null
	 */
	public static function for_dashboard( $data ) {
		if ( ! is_array( $data ) ) {
			return null;
		}

		$widgets = array();

		foreach ( (array) $data['widgets'] as $slug => $usage ) {
			$ids   = (array) $usage['posts'];
			$posts = self::describe_posts( array_slice( $ids, 0, self::POSTS_SHOWN ) );

			$widgets[ $slug ] = array(
				'count'      => (int) $usage['count'],
				'post_count' => (int) $usage['post_count'],
				'posts'      => $posts,
				// Where the next page of the list starts; 0 when everything stored is listed.
				'next'       => count( $ids ) > self::POSTS_SHOWN ? self::POSTS_SHOWN : 0,
			);
		}

		return array(
			'time'    => (int) $data['time'],
			'ago'     => human_time_diff( (int) $data['time'] ),
			'scanned' => (int) $data['scanned'],
			'widgets' => $widgets,
		);
	}
}
