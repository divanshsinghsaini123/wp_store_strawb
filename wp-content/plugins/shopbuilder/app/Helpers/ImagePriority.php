<?php
/**
 * Product loop image priority resolver.
 *
 * Decides the loading hint (fetchpriority / loading) for a product image from
 * its one-based position in a server-rendered product collection.
 *
 * @package RadiusTheme\SB
 */

namespace RadiusTheme\SB\Helpers;

// Do not allow directly accessing this file.
if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * ImagePriority Class.
 *
 * Single source of truth for product loop image hints:
 * - 'high'  : loading="eager" + fetchpriority="high" (first mobile row of the Custom Product Archive).
 * - 'eager' : loading="eager" only.
 * - 'lazy'  : loading="lazy" (beyond the eager window, when lazy loading is enabled).
 * - false   : no hint, WordPress core / Elementor decide (position unknown).
 */
class ImagePriority {

	/**
	 * Loop meta flag set by the Custom Product Archive loop; only it may receive 'high'.
	 *
	 * @var string
	 */
	const HIGH_PRIORITY_SCOPE = 'rtsb_image_priority_scope';

	/**
	 * Default number of eager-loaded images.
	 *
	 * @var int
	 */
	const DEFAULT_EAGER_COUNT = 6;

	/**
	 * Default (and maximum computed) high-priority count.
	 *
	 * @var int
	 */
	const DEFAULT_HIGH_COUNT = 2;

	/**
	 * Resolve the image hint for a product position.
	 *
	 * @param mixed $position One-based product position. Anything else counts as missing.
	 * @param array $meta     Loop meta values.
	 *
	 * @return string|false 'high', 'eager', 'lazy' or false (no hint).
	 */
	public static function resolve( $position, array $meta = [] ) {
		$position = self::normalize_position( $position );

		if ( ! $position ) {
			return false;
		}

		if ( ! empty( $meta[ self::HIGH_PRIORITY_SCOPE ] ) && $position <= self::high_count( $meta ) ) {
			return 'high';
		}

		if ( $position <= self::eager_count( $meta ) ) {
			return 'eager';
		}

		return wp_lazy_loading_enabled( 'img', 'wp_get_attachment_image' ) ? 'lazy' : false;
	}

	/**
	 * Normalize a product position.
	 *
	 * @param mixed $position Raw position.
	 *
	 * @return int Positive one-based position, or 0 when missing/invalid.
	 */
	public static function normalize_position( $position ) {
		if ( is_int( $position ) ) {
			return $position > 0 ? $position : 0;
		}

		if ( is_string( $position ) && preg_match( '/^[0-9]+$/D', $position ) ) {
			return max( 0, (int) $position );
		}

		return 0;
	}

	/**
	 * Number of images receiving fetchpriority="high".
	 *
	 * Defaults to the mobile column count (the first mobile row), capped at
	 * DEFAULT_HIGH_COUNT so high-priority requests never compete. Desktop
	 * columns are ignored: the server cannot know the viewport. Missing or
	 * invalid mobile columns fall back to DEFAULT_HIGH_COUNT.
	 *
	 * @param array $meta Loop meta values.
	 *
	 * @return int
	 */
	public static function high_count( array $meta = [] ) {
		$m_cols  = self::normalize_position( $meta['m_cols'] ?? null );
		$default = $m_cols ? min( $m_cols, self::DEFAULT_HIGH_COUNT ) : self::DEFAULT_HIGH_COUNT;

		return max( 0, (int) apply_filters( 'rtsb/loop/fetchpriority_high_count', $default, $meta ) );
	}

	/**
	 * Number of images receiving loading="eager".
	 *
	 * @param array $meta Loop meta values.
	 *
	 * @return int
	 */
	public static function eager_count( array $meta = [] ) {
		return max( 0, (int) apply_filters( 'rtsb/loop/eager_image_count', self::DEFAULT_EAGER_COUNT, $meta ) );
	}
}
