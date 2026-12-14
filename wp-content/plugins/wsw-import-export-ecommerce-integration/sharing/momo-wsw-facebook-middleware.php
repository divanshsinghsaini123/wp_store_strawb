<?php
/**
 * Facebook Middleware
 *
 * @package momowsw
 */

defined( 'ABSPATH' ) or die( 'No script kiddies please!' );

define( 'MOMOWSW_FB_MIDDLEWARE_ROUTE', 'momo-wsw-ftmware' );
define( 'MOMOWSW_FB_MIDDLEWARE_VERSION', 'v1' );
define( 'MOMOWSW_FB_REDIRECTION_URI', get_rest_url( null, MOMOWSW_FB_MIDDLEWARE_ROUTE . '/' . MOMOWSW_FB_MIDDLEWARE_VERSION . '/callback' ) );
define( 'MOMOWSW_FB_ORIGIN', get_site_url() );
add_action( 'rest_api_init', 'momowsw_register_sharing_rest_route' );
/**
 * Registers the REST routes for the Facebook middleware.
 *
 * These routes are used by the client-side app to log in to Facebook and
 * retrieve an access token.
 */
function momowsw_register_sharing_rest_route() {
	register_rest_route(
		MOMOWSW_FB_MIDDLEWARE_ROUTE . '/' . MOMOWSW_FB_MIDDLEWARE_VERSION,
		'/login',
		array(
			'methods'             => 'GET',
			'callback'            => 'momo_wsw_facebook_login_handler',
			'permission_callback' => function() { return true; },
		)
	);
	register_rest_route(
		MOMOWSW_FB_MIDDLEWARE_ROUTE . '/' . MOMOWSW_FB_MIDDLEWARE_VERSION,
		'/callback',
		array(
			'methods'             => 'GET',
			'callback'            => 'momo_wsw_facebook_callback_handler',
			'permission_callback' => function() { return true; },
		)
	);
}

/**
 * Handles the Facebook login request.
 *
 * This endpoint is used by the client-side app to log in to Facebook and
 * retrieve an access token.
 *
 * @param WP_REST_Request $request The request object.
 * @return WP_REST_Response The response object.
 *
 * @example
 * {
 *   "error": "Missing app ID or app token"
 * }
 */
function momo_wsw_facebook_login_handler( WP_REST_Request $request ) {
	$sharing_settings = get_option( 'momo_wsw_sharing_settings' );
	$app_id           = isset( $sharing_settings['app_id'] ) ? $sharing_settings['app_id'] : '';
	$app_secret       = isset( $sharing_settings['app_secret'] ) ? $sharing_settings['app_secret'] : '';
	if ( empty( $app_id ) || empty( $app_secret ) ) {
		return new WP_REST_Response( array( 'error' => 'Missing app ID or app token' ), 400 );
	}
	$state        = wp_create_nonce( 'facebook_login' );
	$origin       = $request->get_param( 'origin' );
	$redirect_uri = MOMOWSW_FB_REDIRECTION_URI;
	$url          = "https://www.facebook.com/v20.0/dialog/oauth?client_id={$app_id}&redirect_uri=" . rawurlencode( $redirect_uri ) . "&state={$state}&scope=public_profile,pages_show_list,pages_manage_posts,read_insights,pages_read_engagement,pages_read_user_content,pages_manage_metadata" . '&origin=' . $origin;
	$url          = "https://www.facebook.com/v20.0/dialog/oauth?client_id={$app_id}&redirect_uri=" . rawurlencode( $redirect_uri ) . "&state={$state}&scope=public_profile,pages_show_list,pages_manage_posts,pages_read_engagement" . '&origin=' . $origin;
	wp_redirect( $url );
	exit;
}

/**
 * Handles the Facebook callback request.
 *
 * This endpoint is used by the client-side app to retrieve an access token
 * after the user has authorized the app.
 *
 * @param WP_REST_Request $request The request object.
 * @return WP_REST_Response The response object.
 *
 * @example
 * {
 *   "status": "success",
 *   "access_token": "long-lived access token",
 *   "user_id": "Facebook user ID",
 *   "pages": [
 *     {
 *       "access_token": "page access token",
 *       "id": "page ID",
 *       "name": "page name"
 *     }
 *   ],
 *   "origin": "https://example.com" // The origin URL of the request
 * }
 */
function momo_wsw_facebook_callback_handler( WP_REST_Request $request ) {
	$code   = $request->get_param( 'code' );
	$state  = $request->get_param( 'state' );
	$origin = $request->get_param( 'origin' );

	if ( ! wp_verify_nonce( $state, 'facebook_login' ) ) {
		return new WP_REST_Response( array( 'error' => 'Invalid state'), 400 );
	}

	$sharing_settings = get_option( 'momo_wsw_sharing_settings' );
	$app_id           = isset( $sharing_settings['app_id'] ) ? $sharing_settings['app_id'] : '';
	$app_secret        = isset( $sharing_settings['app_secret'] ) ? $sharing_settings['app_secret'] : '';
	if ( empty( $app_id ) || empty( $app_secret ) ) {
		return new WP_REST_Response( array( 'error' => 'Missing app ID or app token' ), 400 );
	}
	$redirect_uri = MOMOWSW_FB_REDIRECTION_URI;

	// Get short-lived access token.
	$token_url = 'https://graph.facebook.com/v20.0/oauth/access_token?' .
		"client_id={$app_id}&" .
		'redirect_uri=' . rawurlencode( $redirect_uri ) . '&' .
		"client_secret={$app_secret}&" .
		"code={$code}";

	$response = wp_remote_get( $token_url );
	if ( is_wp_error( $response ) ) {
		return new WP_REST_Response( array( 'error' => 'Failed to retrieve access token' ), 400 );
	}

	$body = wp_remote_retrieve_body( $response );
	$data = json_decode( $body, true );

	if ( isset( $data['access_token'] ) ) {
		$short_lived_token = $data['access_token'];

		// Exchange short-lived token for long-lived token.
		$long_token_url = "https://graph.facebook.com/v20.0/oauth/access_token?" .
			'grant_type=fb_exchange_token&' .
			"client_id={$app_id}&" .
			"client_secret={$app_secret}&" .
			"fb_exchange_token={$short_lived_token}";

		$long_token_response = wp_remote_get( $long_token_url );
		if ( is_wp_error( $long_token_response ) ) {
			return new WP_REST_Response( array( 'error' => 'Failed to retrieve long-lived access token' ), 400 );
		}

		$long_token_body = wp_remote_retrieve_body( $long_token_response );
		$long_token_data = json_decode( $long_token_body, true );

		if ( isset( $long_token_data['access_token'] ) ) {
			$access_token = $long_token_data['access_token'];
			$expires_in   = isset( $long_token_data['expires_in'] ) ? $long_token_data['expires_in'] : 3600; // Default to 1 hour if not provided.

			// Get user ID.
			$user_url      = "https://graph.facebook.com/v20.0/me?access_token={$access_token}";
			$user_response = wp_remote_get( $user_url );
			if ( is_wp_error( $user_response ) ) {
				return new WP_REST_Response( array( 'error' => 'Failed to retrieve user data' ), 400 );
			}

			$user_body = wp_remote_retrieve_body( $user_response );
			$user_data = json_decode( $user_body, true );

			if ( isset( $user_data['id'] ) ) {
				$user_id = $user_data['id'];

				// Get user pages.
				$pages_url      = "https://graph.facebook.com/v20.0/me/accounts?access_token={$access_token}";
				$pages_response = wp_remote_get( $pages_url );
				if ( is_wp_error( $pages_response ) ) {
					return new WP_REST_Response( array( 'error' => 'Failed to retrieve pages' ), 400 );
				}

				$pages_body = wp_remote_retrieve_body( $pages_response );
				$pages_data = json_decode( $pages_body, true );

				if ( isset( $pages_data['data'] ) ) {
					// Save the access token and pages in a transient or any storage.
					set_transient( 'facebook_access_token', $access_token, $expires_in );
					set_transient( 'facebook_pages', $pages_data['data'], $expires_in );

					// Ensure origin parameter is properly validated.
					$origin = esc_url_raw( $origin ); // Make sure origin is a valid URL.

					// Return a success message to close the popup window.
					$response_data = array(
						"status"       => "success",
						"access_token" => $access_token,
						"user_id"      => $user_id,
						"pages"        => $pages_data['data'],
						"origin"       => $origin
					);

					$response_json = json_encode( $response_data );

					header( 'Content-Type: text/html' );
					echo '<!DOCTYPE html>';
					echo '<html><body>';
					echo '<script>';
					echo 'console.log("Sending message to parent window from popup");';
					echo 'if (window.opener) {';
					echo 'console.log("Inside Opener");';
					echo '    var data = ' . $response_json . ';';
					echo '    window.opener.postMessage(data, "*");'; // Allow any origin for testing.
					echo '}';
					echo 'window.close();';
					echo '</script>';
					echo '</body></html>';
					exit;

				} else {
					return new WP_REST_Response( array( 'error' => 'Failed to retrieve pages data' ), 400 );
				}
			} else {
				return new WP_REST_Response( array( 'error' => 'Failed to retrieve user ID' ), 400 );
			}
		} else {
			return new WP_REST_Response( array( 'error' => 'Failed to retrieve long-lived access token' ), 400 );
		}
	} else {
		return new WP_REST_Response( array( 'error' => 'Failed to retrieve access token' ), 400 );
	}
}
