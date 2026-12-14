<?php
/**
 * Strawb Gmail SMTP transport and Contact Us customer confirmation email.
 *
 * Reads SMTP credentials from wp-config.php constants:
 *   define( 'STRAWB_SMTP_USER', 'divansh.core@gmail.com' );
 *   define( 'STRAWB_SMTP_PASS', 'your-16-char-app-password' );
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolve configured Gmail SMTP username.
 */
function strawb_smtp_username() {
	return defined( 'STRAWB_SMTP_USER' ) && STRAWB_SMTP_USER
		? (string) STRAWB_SMTP_USER
		: 'divansh.core@gmail.com';
}

/**
 * Resolve configured Gmail SMTP app password (spaces stripped).
 */
function strawb_smtp_password() {
	if ( ! defined( 'STRAWB_SMTP_PASS' ) ) {
		return '';
	}
	return preg_replace( '/\s+/', '', (string) STRAWB_SMTP_PASS );
}

add_filter(
	'wp_mail_from',
	function ( $from ) {
		return '' !== strawb_smtp_password() ? strawb_smtp_username() : $from;
	},
	99
);

add_filter(
	'wp_mail_from_name',
	function ( $name ) {
		return '' !== strawb_smtp_password() ? 'Strawb' : $name;
	},
	99
);

add_action(
	'phpmailer_init',
	function ( $phpmailer ) {
		$pass = strawb_smtp_password();
		if ( '' === $pass ) {
			return;
		}

		$user = strawb_smtp_username();

		$phpmailer->isSMTP();
		$phpmailer->Host       = 'smtp.gmail.com';
		$phpmailer->Port       = 587;
		$phpmailer->SMTPSecure = 'tls';
		$phpmailer->SMTPAuth   = true;
		$phpmailer->Username   = $user;
		$phpmailer->Password   = $pass;

		// Ensure Gmail accepts the envelope/From address while keeping Reply-To intact.
		$phpmailer->setFrom( $user, 'Strawb', false );
		$phpmailer->Sender = $user;
	},
	99
);

add_action(
	'grunion_after_message_sent',
	function ( $post_id, $to, $subject, $message, $headers, $all_values, $extra_values ) {
		if ( '' === strawb_smtp_password() ) {
			return;
		}
		if ( empty( $post_id ) || 'spam' === get_post_status( $post_id ) ) {
			return;
		}
		if ( get_post_meta( $post_id, '_strawb_confirmation_sent', true ) ) {
			return;
		}

		$author_email = '';
		$author_name  = '';

		if ( class_exists( '\Automattic\Jetpack\Forms\ContactForm\Feedback' ) ) {
			$feedback = \Automattic\Jetpack\Forms\ContactForm\Feedback::get( (int) $post_id );
			if ( $feedback ) {
				$author_email = (string) $feedback->get_author_email();
				$author_name  = (string) $feedback->get_author();
			}
		}

		if ( ! is_email( $author_email ) && is_array( $all_values ) ) {
			foreach ( $all_values as $k => $v ) {
				if ( is_string( $v ) && is_email( trim( $v ) ) ) {
					$author_email = trim( $v );
					break;
				}
			}
		}

		if ( ! is_email( $author_email ) ) {
			return;
		}

		if ( '' === trim( $author_name ) && is_array( $all_values ) ) {
			foreach ( $all_values as $k => $v ) {
				if ( false !== stripos( (string) $k, 'name' ) && is_string( $v ) && '' !== trim( $v ) ) {
					$author_name = trim( $v );
					break;
				}
			}
		}

		$greeting = '' !== trim( $author_name ) ? 'Hi ' . esc_html( $author_name ) . ',' : 'Hi there,';
		$site_url = esc_url( home_url( '/' ) );

		$confirm_subject = 'Thanks for contacting Strawb!';
		$confirm_body    = '<div style="font-family:Arial,Helvetica,sans-serif;max-width:560px;margin:0 auto;color:#121212;line-height:1.6;">'
			. '<h2 style="margin-bottom:12px;">Thanks for reaching out to Strawb!</h2>'
			. '<p>' . $greeting . '</p>'
			. '<p>We have received your message via our Contact Us form. Our team will get back to you as soon as possible.</p>'
			. '<p style="margin-top:20px;">Warm regards,<br><strong>Strawb</strong><br><a href="' . $site_url . '" style="color:#121212;">strawb</a></p>'
			. '</div>';

		$confirm_headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'Reply-To: Strawb <strawb.india@gmail.com>',
		);

		$sent = wp_mail( $author_email, $confirm_subject, $confirm_body, $confirm_headers );
		if ( $sent ) {
			update_post_meta( $post_id, '_strawb_confirmation_sent', '1' );
		}
	},
	10,
	7
);
