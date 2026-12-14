<?php
/**
 * Sharing Included
 *
 * @package momowsw
 * @author MoMo Themes
 * @since v2.3.0
 */
class MoMo_WSW_Sharing_Init {
	/**
	 * Constructor
	 */
	public function __construct() {
		require_once 'momo-wsw-facebook-middleware.php';
		if ( is_admin() ) {
			include_once 'admin/class-momo-wsw-sharing-admin.php';
			include_once 'admin/class-momo-wsw-sharing-insights-ajax.php';
		}
		add_action( 'wp_ajax_momo_share_to_facebook_callback', array( $this, 'momo_share_to_facebook_callback' ) );
		add_action( 'wp_ajax_momo_save_fb_user_info_callback', array( $this, 'momo_save_fb_user_info_callback' ) );
		add_action( 'wp_ajax_momo_check_access_token_status', array( $this, 'momo_check_access_token_status' ) );
		add_action( 'wp_ajax_momo_share_to_facebook_delete', array( $this, 'momo_share_to_facebook_delete' ) );
		//add_action( 'wp_ajax_momo_get_posts_insights', array( $this, 'momo_get_posts_insights' ) );

		add_action( 'admin_enqueue_scripts', array( $this, 'momowsw_print_admin_ss' ) );

		add_action( 'post_submitbox_start', array( $this, 'add_facebook_share_button_admin' ) );
		add_action( 'enqueue_block_editor_assets', array( $this, 'momo_sharing_enqueue_gutenberg_assets' ) );

		$sharing_settings = get_option( 'momo_wsw_sharing_settings' );

		if ( isset( $sharing_settings['enable_auto_post'] ) && $sharing_settings['enable_auto_post'] == 'on' ) {
			//add_action( 'woocommerce_new_product', array( $this, 'momo_wsw_autopost_to_facebook' ), 10, 1 );
			add_action( 'save_post_product', array( $this, 'momo_wsw_autopost_to_facebook_transition' ), 10, 3 );
		}
		add_action( 'admin_notices', array( $this, 'show_wsw_fb_sharing_admin_notice' ) );
	}
	/**
	 * Displays an admin notice for Facebook sharing.
	 *
	 * Retrieves a transient containing the notice details and displays it
	 * as an admin notice. The notice can be of type 'success' or 'error',
	 * which determines the CSS class used for styling. After displaying the
	 * notice, the transient is deleted to prevent repeated display.
	 */
	public function show_wsw_fb_sharing_admin_notice() {
		$notice = get_transient( 'momowsw_fb_sharing_admin_notice' );

		if ( $notice ) {
			$class = $notice['type'] === 'success' ? 'notice-success' : 'notice-error';
			echo '<div class="notice ' . esc_attr( $class ) . '"><p>' . esc_html( $notice['message'] ) . '</p></div>';
			delete_transient( 'momowsw_fb_sharing_admin_notice' ); // Remove it after showing.
		}
	}
	/**
	 * Triggers the autopost to Facebook for a product.
	 *
	 * This function is hooked into the `woocommerce_new_product` action hook.
	 * It calls `momo_wsw_autopost_to_facebook_callback` to do the actual work.
	 *
	 * @param int $product_id The product ID.
	 */
	public function momo_wsw_autopost_to_facebook( $product_id ) {
		$response = $this->momo_wsw_autopost_to_facebook_callback( $product_id );
	}
	/**
	 * Handles the transition of a product's status to publish and triggers Facebook autoposting.
	 *
	 * Checks if the post type is a product and if the new status is 'publish'. If the product
	 * is newly published, it calls the autopost to Facebook callback to share the product.
	 * Sets a transient notice based on the success or failure of the autopost attempt.
	 *
	 * @param integer $post_id The new status of the post.
	 * @param WP_Post $post The previous status of the post.
	 * @param string  $update The post object.
	 */

	public function momo_wsw_autopost_to_facebook_transition( $post_id, $post, $update ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		// Ensure this runs only when the product is published for the first time.
		if ( $update && 'publish' === get_post_status( $post_id ) ) {

			// Prevent duplicate API calls.
			if ( get_post_meta( $post_id, '_facebook_post_id', true ) ) {
				return;
			}
			$product_id = $post_id;
			$response   = $this->momo_wsw_autopost_to_facebook_callback( $product_id, 'nonajax' );
			if ( is_wp_error( $response ) ) {
				$error_message = $response->get_error_message();
				set_transient( 'momowsw_fb_sharing_admin_notice', ['type' => 'error', 'message' => $error_message], 30);
			} else {
				if ( isset( $response['status'] ) && 'good' === $response['status'] ) {
					set_transient( 'momowsw_fb_sharing_admin_notice', [ 'type' => 'success', 'message' => 'Auto posted product successfully to Facebook page!'], 30 );
				} else {
					set_transient( 'momowsw_fb_sharing_admin_notice', [ 'type' => 'error', 'message' => 'Something went wrong. Please try again.'], 30);
				}
			}
		}
	}
	/**
	 * Callback function to share a product on Facebook.
	 *
	 * @param int    $product_id The product ID.
	 * @param string $type       The type of request, either 'ajax' or not.
	 *
	 * @return object The response object.
	 */
	public function momo_wsw_autopost_to_facebook_callback( $product_id, $type = 'ajax' ) {
		// Retrieve product information.
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			if ( 'ajax' === $type ) {
				echo wp_json_encode(
					array(
						'status' => 'bad',
						'msg'    => esc_html__( 'Product not Found.', 'momowsw' ),
					)
				);
				exit;
			} else {
				return new WP_Error( 'product_not_found', esc_html__( 'Product not Found.', 'momowsw' ) );
			}
		}

		$product_title       = $product->get_title();
		$product_url         = get_permalink( $product_id );
		$product_image_url   = wp_get_attachment_url( $product->get_image_id() );
		$product_description = $product->get_description();
		$product_price       = $product->get_price();

		// Create the post content.
		$post_content = array(
			'message'     => "$product_title\n\n$product_description\n\nPrice: $product_price\n\n$product_url",
			'link'        => $product_url,
			'picture'     => $product_image_url,
			'caption'     => $product_title,
			'description' => $product_description,
		);

		// Retrieve Facebook user_id and access_token from options.
		$momo_facebook_sharing = get_option( 'momo_facebook_sharing' );
		if ( ! $momo_facebook_sharing || ! isset( $momo_facebook_sharing['ID'] ) || ! isset( $momo_facebook_sharing['access_token'] ) ) {
			if ( 'ajax' === $type ) {
				echo wp_json_encode(
					array(
						'status' => 'bad',
						'msg'    => esc_html__( 'Facebook credentials not found.', 'momowsw' ),
					)
				);
				exit;
			} else {
				return new WP_Error( 'facebook_credentials_not_found', esc_html__( 'Facebook credentials not found.', 'momowsw' ) );
			}
		}

		$facebook_user_id = $momo_facebook_sharing['ID'];
		$access_token     = $momo_facebook_sharing['access_token'];
		$page_data        = isset( $momo_facebook_sharing['page_data'] ) ? $momo_facebook_sharing['page_data'] : array();
		if ( empty( $page_data ) ) {
			if ( 'ajax' === $type ) {
				echo wp_json_encode(
					array(
						'status' => 'bad',
						'msg'    => esc_html__( 'Page related credentials not found.', 'momowsw' ),
					)
				);
				exit;
			} else {
				return new WP_Error( 'page_related_credentials_not_found', esc_html__( 'Page related credentials not found.', 'momowsw' ) );
			}
		}

		foreach ( $page_data as $data ) {
			$access_token     = $data['access_token'];
			$facebook_api_url = "https://graph.facebook.com/v20.0/{$data['id']}/feed";
			$response         = wp_remote_post(
				$facebook_api_url,
				array(
					'body'    => array(
						'message'      => $post_content['message'],
						'access_token' => $access_token,
					),
					'headers' => array(
						'Content-Type' => 'application/json',
					),
				)
			);

		}
		if ( is_wp_error( $response ) ) {
			if ( 'ajax' === $type ) {
				echo wp_json_encode(
					array(
						'status' => 'bad',
						'msg'    => esc_html__( 'Error posting to Facebook: .', 'momowsw' ) . $response->get_error_message(),
					)
				);
				exit;
			} else {
				return new WP_Error( 'error_posting_to_facebook', esc_html__( 'Error posting to Facebook: .', 'momowsw' ) . $response->get_error_message() );
			}
		} else {
			$body = wp_remote_retrieve_body( $response );
			$body = json_decode( $body );
			if ( isset( $body->id ) ) {
				$msg    = esc_html__( 'Product shared successfully.', 'momowsw' );
				$status = 'good';

				$facebook_post_id = $body->id;
				update_post_meta( $product_id, '_facebook_post_id', $facebook_post_id );
				update_post_meta( $product_id, '_facebook_page_id', $data['id'] );
			} else {
				$msg    = esc_html__( 'Trouble sharing product.', 'momowsw' );
				$status = 'bad';
			}
			if ( 'ajax' === $type ) {
				echo wp_json_encode(
					array(
						'status' => $status,
						'msg'    => $msg,
					)
				);
				exit;
			} else {
				return array(
					'status' => $status,
					'msg'    => $msg,
				);
			}
		}
		if ( 'ajax' === $type ) {
			echo wp_json_encode(
				array(
					'status' => 'bad',
					'msg'    => esc_html__( 'Trouble sharing product.', 'momowsw' ),
				)
			);
			exit;
		} else {
			return new WP_Error( 'trouble_sharing_product', esc_html__( 'Trouble sharing product.', 'momowsw' ) );
		}
	}
	/**
	 * Get Post Insights
	 *
	 * @return void
	 */
	public function momo_get_posts_insights() {
		$res = check_ajax_referer( 'momo_ajax_nonce', 'nonce' );
		if ( isset( $_POST['action'] ) && 'momo_get_posts_insights' !== $_POST['action'] ) {
			return;
		}
		$content  = $this->momo_display_engagement_metrics();
		$details  = $this->momo_get_fb_page_details();
		$insights = $this->momo_get_fb_page_insights();
		echo wp_json_encode(
			array(
				'status'  => 'good',
				'content' => $content,
			)
		);
		exit;
	}
	/**
	 * Get Facebook Page Details
	 */
	public function momo_get_fb_page_details() {
		$momo_facebook_sharing = get_option( 'momo_facebook_sharing' );

		$facebook_user_id = $momo_facebook_sharing['ID'];
		$access_token     = $momo_facebook_sharing['access_token'];
		$page_data        = isset( $momo_facebook_sharing['page_data'] ) ? $momo_facebook_sharing['page_data'] : array();
		$status           = array();
		foreach ( $page_data as $data ) {
			$page_access_token = $data['access_token'];
			$facebook_api_url  = "https://graph.facebook.com/{$data['id']}/?fields=name,id,fan_count,about,category,location,phone,website&access_token={$page_access_token}";
			$response          = wp_remote_get( $facebook_api_url );
			if ( is_wp_error( $response ) ) {
				$status[ $data['id'] ] = array(
					'name'   => $data['name'],
					'status' => 'error',
					'msg'    => esc_html__( 'WP Error', 'momowsw' ),
				);
			} else {
				$body = wp_remote_retrieve_body( $response );
				$body = json_decode( $body );
				$status[ $data['id'] ] = array(
					'name'   => $data['name'],
					'status' => 'good',
					'msg'    => esc_html__( 'Page Details', 'momowsw' ),
					'body'   => $body,
				);
			}
		}
		return $status;
	}
	/**
	 * Get Facebook Page Details
	 */
	public function momo_get_fb_page_insights() {
		$momo_facebook_sharing = get_option( 'momo_facebook_sharing' );

		$facebook_user_id = $momo_facebook_sharing['ID'];
		$access_token     = $momo_facebook_sharing['access_token'];
		$page_data        = isset( $momo_facebook_sharing['page_data'] ) ? $momo_facebook_sharing['page_data'] : array();
		$status           = array();//
		foreach ( $page_data as $data ) {
			$page_access_token = $data['access_token'];
			$facebook_api_url  = "https://graph.facebook.com/{$data['id']}/insights?metric=page_fan_adds,page_impressions,page_post_engagements&period=lifetime&access_token={$page_access_token}";
			$response          = wp_remote_get( $facebook_api_url );
			if ( is_wp_error( $response ) ) {
				$status[ $data['id'] ] = array(
					'name'   => $data['name'],
					'status' => 'error',
					'msg'    => esc_html__( 'WP Error', 'momowsw' ),
				);
			} else {
				$body = wp_remote_retrieve_body( $response );
				$body = json_decode( $body );

				$status[ $data['id'] ] = array(
					'name'   => $data['name'],
					'status' => 'good',
					'msg'    => esc_html__( 'Page Insights', 'momowsw' ),
					'body'   => $body,
				);
			}
		}
		return $status;
	}
	/**
	 * Delete data
	 *
	 * @return void
	 */
	public function momo_share_to_facebook_delete() {
		$res = check_ajax_referer( 'momo_ajax_nonce', 'nonce' );
		if ( isset( $_POST['action'] ) && 'momo_share_to_facebook_delete' !== $_POST['action'] ) {
			return;
		}
		delete_option( 'momo_facebook_sharing' );
		echo wp_json_encode(
			array(
				'status' => 'good',
				'msg'    => esc_html__( 'Facebook sharing data deleted successfully.', 'momowsw' ),
			)
		);
		exit;
	}
	/**
	 * Check access token status
	 *
	 * @return void
	 */
	public function momo_check_access_token_status() {
		$res = check_ajax_referer( 'momo_ajax_nonce', 'nonce' );
		if ( isset( $_POST['action'] ) && 'momo_check_access_token_status' !== $_POST['action'] ) {
			return;
		}
		$code = 100;

		$momo_facebook_sharing = get_option( 'momo_facebook_sharing' );

		if ( ! $momo_facebook_sharing || ! isset( $momo_facebook_sharing['ID'] ) || ! isset( $momo_facebook_sharing['access_token'] ) ) {
			echo wp_json_encode(
				array(
					'status' => 'bad',
					'code'   => 111,
					'msg'    => esc_html__( 'Empty access token or user ID.', 'momowsw' ),
				)
			);
			exit;
		}
		$facebook_user_id = $momo_facebook_sharing['ID'];
		$access_token     = $momo_facebook_sharing['access_token'];
		$page_data        = isset( $momo_facebook_sharing['page_data'] ) ? $momo_facebook_sharing['page_data'] : array();
		if ( empty( $page_data ) ) {
			echo wp_json_encode(
				array(
					'status' => 'bad',
					'code'   => 112,
					'msg'    => esc_html__( 'Empty page access token.', 'momowsw' ),
				)
			);
			exit;
		}
		$status = array();
		foreach ( $page_data as $data ) {
			$page_access_token = $data['access_token'];
			$facebook_api_url  = "https://graph.facebook.com/debug_token?input_token={$access_token}&access_token={$page_access_token}";
			$response          = wp_remote_get( $facebook_api_url );
			if ( is_wp_error( $response ) ) {
				$status[ $data['id'] ] = array(
					'name'   => $data['name'],
					'status' => 'error',
					'msg'    => esc_html__( 'WP Error', 'momowsw' ),
				);
			} else {
				$body = wp_remote_retrieve_body( $response );
				$body = json_decode( $body );
				if ( isset( $body->error ) ) {
					$code = 403;

					$status[ $data['id'] ] = array(
						'name'         => $data['name'],
						'status'       => 'error',
						'msg'          => $body->error->message,
						'access_token' => $page_access_token,
					);
				} else {
					$code = 200;
					$status[ $data['id'] ] = array(
						'name'         => $data['name'],
						'status'       => 'good',
						'msg'          => $body->data,
						'access_token' => $page_access_token,
					);
				}
			}
		}
		echo wp_json_encode(
			array(
				'status' => 'good',
				'code'   => $code,
				'msg'    => esc_html__( 'Facebook page data populated.', 'momowsw' ),
				'data'   => $status,
			)
		);
		exit;
	}
	/**
	 * Share post (product) on Facebook
	 */
	public function momo_share_to_facebook_callback() {
		$res = check_ajax_referer( 'momo_ajax_nonce', 'nonce' );
		if ( isset( $_POST['action'] ) && 'momo_share_to_facebook_callback' !== $_POST['action'] ) {
			return;
		}
		$product_id = isset( $_POST['product_id'] ) ? intval( sanitize_text_field( wp_unslash( $_POST['product_id'] ) ) ) : 0;
		if ( ! $product_id ) {
			echo wp_json_encode(
				array(
					'status' => 'bad',
					'msg'    => esc_html__( 'Invalid product ID.', 'momowsw' ),
				)
			);
			exit;
		}

		$response = $this->momo_wsw_autopost_to_facebook_callback( $product_id, 'ajax' );
	}
	/**
	 * Get Products Insights
	 */
	public function momo_display_engagement_metrics() {
		// Fetch all products with Facebook Post IDs.
		$args = array(
			'post_type'  => 'product',
			'meta_query' => array(
				array(
					'key'     => '_facebook_post_id',
					'compare' => 'EXISTS',
				),
			),
		);

		$query = new WP_Query( $args );
		ob_start();
		if ( $query->have_posts() ) {
			echo '<table>';
			echo '<tr><th>Product</th><th>Facebook Post</th><th>Engaged Users</th><th>Reactions</th><th>Impressions</th><th>Clicks</th></tr>';

			while ( $query->have_posts() ) {
				$query->the_post();
				$product_id       = get_the_ID();
				$facebook_post_id = get_post_meta( $product_id, '_facebook_post_id', true );

				// Fetch engagement metrics.
				$metrics = $this->momo_get_facebook_post_engagement( $facebook_post_id );
				$likes   = isset( $metrics['reactions']['like'] ) ? $metrics['reactions']['like'] : 'N/A';
				echo '<tr>';
				echo '<td>' . get_the_title() . '</td>';
				echo '<td><a href="https://www.facebook.com/' . $facebook_post_id . '" target="_blank">View Post</a></td>';
				echo '<td>' . $metrics['engaged_users'] . '</td>';
				echo '<td>' . $likes . '</td>';
				echo '<td>' . $metrics['impressions'] . '</td>';
				echo '<td>' . $metrics['clicks'] . '</td>';
				echo '</tr>';
			}

			echo '</table>';
		} else {
			echo '<p>No products with Facebook posts found.</p>';
		}

		wp_reset_postdata();
		return ob_get_clean();
	}

	/**
	 * Add share button to woocommerce
	 */
	public function add_facebook_share_button_admin() {
		global $post, $momowsw;
		if ( ! is_object( $post ) ) {
			return;
		}

		if ( 'product' !== $post->post_type ) {
			return;
		}
		$woo_product_id        = $post->ID;
		$momo_facebook_sharing = get_option( 'momo_facebook_sharing' );
		$msg                   = '';
		$class                 = '';
		$code                  = 100;
		if ( ! $momo_facebook_sharing || ! isset( $momo_facebook_sharing['ID'] ) || ! isset( $momo_facebook_sharing['access_token'] ) ) {
			$msg   = esc_html__( 'Empty access token or user ID for facebook sharing.', 'momowsw' );
			$class = 'show warning';
			$code  = 300;
		}
		?>
		<div class="momo-be-post-submitbox">
			<div class="momo-be-post-sb-message <?php echo esc_attr( $class ); ?>">
				<?php echo esc_html( $msg ); ?>
			</div>
			<?php if ( 300 !== $code ) : ?>
			<div class="momo-post-button momo-be-btn-sharing full"
				id="admin-facebook-share-button"
				data-product-id="<?php echo esc_attr( $woo_product_id ); ?>"
				>
				<span class="momo-be-spinner"></span>
				<span class="momo-be-spinner-text"><?php esc_html_e( 'Share it on Facebook', 'momowsw' ); ?></span>
			</div>
			<?php endif; ?>
		</div>
		<?php
	}
	/**
	 * Enqueue script and styles
	 */
	public function momowsw_print_admin_ss() {
		global $momowsw;
		wp_enqueue_script( 'handlebars-js', 'https://cdn.jsdelivr.net/npm/handlebars@latest/dist/handlebars.min.js', array(), null, $momowsw->version );
		wp_register_script( 'momowsw_sharing_admin_script', $momowsw->plugin_url . 'sharing/momo_wsw_sharing_admin.js', array( 'jquery', 'jquery-ui-tabs' ), $momowsw->version, true );
		wp_register_script( 'momowsw_sharing_insights_script', $momowsw->plugin_url . 'sharing/momo_wsw_sharing_insights.js', array( 'jquery', 'jquery-ui-tabs', 'handlebars-js' ), $momowsw->version, true );
		wp_enqueue_style( 'momowsw_sharing_admin_style', $momowsw->plugin_url . 'sharing/momo_wsw_sharing_admin.css', array(), $momowsw->version );
		wp_enqueue_script( 'momowsw_sharing_admin_script' );
		wp_enqueue_script( 'momowsw_sharing_insights_script' );
		$momo_facebook_sharing = get_option( 'momo_facebook_sharing' );
		$sharing_settings      = get_option( 'momo_wsw_sharing_settings' );
		$app_id                = isset( $sharing_settings['app_id'] ) ? $sharing_settings['app_id'] : '';
		$app_secret            = isset( $sharing_settings['app_secret'] ) ? $sharing_settings['app_secret'] : '';
		$page_data             = isset( $momo_facebook_sharing['page_data'] ) ? $momo_facebook_sharing['page_data'] : array();
		wp_localize_script(
			'momowsw_sharing_admin_script',
			'momo_sharing_obj',
			array(
				'ajaxurl'    => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'momo_ajax_nonce' ),
				'app_id'     => $app_id,
				'app_secret' => $app_secret,
				'pages_data' => $page_data,
				'rest_uri'   => get_rest_url( null, MOMOWSW_FB_MIDDLEWARE_ROUTE . '/' . MOMOWSW_FB_MIDDLEWARE_VERSION . '/' ),
				'origin'     => MOMOWSW_FB_ORIGIN,
			)
		);
	}
	/**
	 * Save facebook Access Token
	 */
	public function momo_save_fb_user_info_callback() {
		global $momowsw;
		$res = check_ajax_referer( 'momo_ajax_nonce', 'nonce' );
		if ( isset( $_POST['action'] ) && 'momo_save_fb_user_info_callback' !== $_POST['action'] ) {
			return;
		}
		$access_token = isset( $_POST['access_token'] ) ? sanitize_text_field( wp_unslash( $_POST['access_token'] ) ) : '';
		$page_data    = isset( $_POST['page_data'] ) ? $_POST['page_data'] : array();
		$user_id      = isset( $_POST['user_id'] ) ? intval( $_POST['user_id'] ) : 0;
		if ( $user_id <= 0 || empty( $access_token ) || empty( $page_data ) ) {
			echo wp_json_encode(
				array(
					'status' => 'bad',
					'msg'    => esc_html__( 'Unable to fectch access token / user ID.', 'momowsw' ),
				)
			);
			exit;
		}

		$facebook_sharing = array(
			'ID'           => $user_id,
			'access_token' => $access_token,
			'page_data'    => $page_data,
		);

		update_option( 'momo_facebook_sharing', $facebook_sharing );

		echo wp_json_encode(
			array(
				'status' => 'good',
				'msg'    => esc_html__( 'Access Token saved successfully.', 'momowsw' ),
			)
		);
		exit;
	}
	public function momo_sharing_enqueue_gutenberg_assets() {
		global $momowsw;
		wp_register_script( 'momowsw_sharing_gutenberg_script', $momowsw->plugin_url . 'sharing/momo_wsw_sharing_gutenberg.js', array( 'wp-edit-post', 'wp-components', 'wp-data', 'wp-plugins', 'wp-element', 'wp-i18n' ), $momowsw->version, true );
	}
}
