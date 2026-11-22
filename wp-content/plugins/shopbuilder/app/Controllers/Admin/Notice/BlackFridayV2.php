<?php
/**
 * Black Friday promotional notice controller.
 *
 * @package RadiusTheme\SB
 */

namespace RadiusTheme\SB\Controllers\Admin\Notice;

// Do not allow directly accessing this file.
use RadiusTheme\SB\Traits\SingletonTrait;

if ( ! defined( 'ABSPATH' ) ) {
	exit( 'This script cannot be accessed directly.' );
}

/**
 * Black Friday promotional notice class.
 *
 * Displays a dismissible Black Friday image banner in WordPress admin
 * every year from November 10 to January 5 of the following year.
 */
class BlackFridayV2 {
	/**
	 * Singleton Trait.
	 */
	use SingletonTrait;

	/**
	 * AJAX action / nonce action for dismissing the notice.
	 *
	 * @var string
	 */
	const DISMISS_ACTION = 'ajax_woobundle_notice';

	/**
	 * Nonce action.
	 *
	 * @var string
	 */
	const NONCE_ACTION = 'woobundle-dismissible-notice';

	/**
	 * Initialize the Black Friday notice.
	 *
	 * Sets up the promotional period and hooks the notice display.
	 */
	public function __construct() {
		add_action( 'wp_ajax_' . self::DISMISS_ACTION, [ $this, 'dismiss_notice' ] );

		if ( null !== self::get_season_year() ) {
			add_action( 'admin_init', [ $this, 'black_friday_notice' ] );
		}
	}

	/**
	 * Get the starting year of the active promo season (Nov 10 – Jan 5).
	 *
	 * @return int|null Season start year, or null when outside the promo period.
	 */
	private static function get_season_year() {
		$now  = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested
		$year = (int) wp_date( 'Y', $now );
		$md   = wp_date( 'md', $now );

		if ( $md >= '1110' ) {
			return $year;
		}

		if ( $md <= '0105' ) {
			return $year - 1;
		}

		return null;
	}

	/**
	 * Get the dismiss option key for the active season.
	 *
	 * @param int $season_year Season start year.
	 *
	 * @return string
	 */
	private static function get_notice_key( $season_year ) {
		return 'dismiss_bf_woobundle_notice_' . $season_year;
	}

	/**
	 * Initialize Black Friday admin notice.
	 *
	 * Displays the notice only if it hasn't been dismissed for the current season.
	 *
	 * @return void
	 */
	public function black_friday_notice() {
		$season_year = self::get_season_year();

		if ( null === $season_year || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Check if notice is already dismissed for this season.
		if ( get_option( self::get_notice_key( $season_year ) ) === '1' || isset( $GLOBALS['woobundle_notice'] ) ) {
			return;
		}

		$GLOBALS['woobundle_notice'] = 'woobundle_notice';

		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
		add_action( 'admin_head', [ $this, 'render_dedupe_style' ] );
		add_action( 'admin_notices', [ $this, 'render_notice' ] );
		add_action( 'admin_footer', [ $this, 'render_dismiss_script' ] );
	}

	/**
	 * Enqueue jQuery for dismiss functionality.
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		wp_enqueue_script( 'jquery' );
	}

	/**
	 * Show only the first Black Friday banner when several plugins print one.
	 *
	 * Matches any class containing 'black-friday-notice' (rtsb-, rtrs-, tpg- etc.).
	 * Also makes the dismiss button stand out over the banner image.
	 *
	 * @return void
	 */
	public function render_dedupe_style() {
		?>
		<style id="rtsb-black-friday-dedupe">
			div[class*="black-friday-notice"] ~ div[class*="black-friday-notice"] {
				display: none !important;
			}

			.rtsb-black-friday-notice .notice-dismiss {
				top: 8px;
				right: 8px;
				z-index: 2;
				display: flex;
				align-items: center;
				justify-content: center;
				width: 28px;
				height: 28px;
				padding: 0;
				background: #fff;
				border-radius: 50%;
				box-shadow: 0 2px 6px rgba(0, 0, 0, 0.35);
				cursor: pointer;
				transition: background-color 0.2s ease, transform 0.2s ease;
			}

			.rtsb-black-friday-notice .notice-dismiss:before {
				color: #1d2327;
				transition: color 0.2s ease;
			}

			.rtsb-black-friday-notice .notice-dismiss:hover,
			.rtsb-black-friday-notice .notice-dismiss:focus {
				background: #d63638;
				transform: scale(1.1);
			}

			.rtsb-black-friday-notice .notice-dismiss:hover:before,
			.rtsb-black-friday-notice .notice-dismiss:focus:before {
				color: #fff;
			}

			.rtsb-black-friday-notice .notice-dismiss:focus {
				outline: 2px solid #fff;
				outline-offset: 2px;
			}
		</style>
		<?php
	}

	/**
	 * Render the notice banner.
	 *
	 * @return void
	 */
	public function render_notice() {
		$plugin_name   = 'ShopBuilder';
		$download_link = 'https://www.radiustheme.com/black-friday/';
		?>
		<div class="notice notice-info is-dismissible rtsb-black-friday-notice"
			data-rtsb-dismissable="woobundle_notice"
			style="padding: 0!important;border: 0;">
			<a href="<?php echo esc_url( $download_link ); ?>" style="display: block" target="_blank" rel="noopener">
				<img alt="<?php echo esc_attr( $plugin_name ); ?>"
					style="width: 100%;display: block;min-height: 30px;object-fit: cover"
					src="<?php echo esc_url( rtsb()->get_assets_uri( 'images/all-offer-banner.svg' ) ); ?>"/>
			</a>
		</div>
		<?php
	}

	/**
	 * Render the dismiss handler script.
	 *
	 * @return void
	 */
	public function render_dismiss_script() {
		?>
		<script type="text/javascript">
			(function ($) {
				$(function () {
					setTimeout(function () {
						$('div[data-rtsb-dismissable] .notice-dismiss, div[data-rtsb-dismissable] .button-dismiss').on('click', function (e) {
							e.preventDefault();
							$.post(ajaxurl, {
								'action': <?php echo wp_json_encode( self::DISMISS_ACTION ); ?>,
								'nonce': <?php echo wp_json_encode( wp_create_nonce( self::NONCE_ACTION ) ); ?>
							});
							$(e.target).closest('.is-dismissible').remove();
						});
					}, 1000);
				});
			})(jQuery);
		</script>
		<?php
	}

	/**
	 * AJAX handler: save dismissal state for the current season.
	 *
	 * @return void
	 */
	public function dismiss_notice() {
		// Check user permissions.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error(
				new \WP_Error( 'rtsb_block_user_permission', __( 'User permission error', 'shopbuilder' ) )
			);
		}

		// Verify nonce.
		check_ajax_referer( self::NONCE_ACTION, 'nonce' );

		$season_year = self::get_season_year();

		if ( null !== $season_year ) {
			update_option( self::get_notice_key( $season_year ), '1', false );
		}

		wp_die();
	}
}
