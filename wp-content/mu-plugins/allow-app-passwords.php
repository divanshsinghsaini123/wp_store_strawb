<?php
/**
 * Plugin Name: Allow Application Passwords on HTTP
 */
add_filter( 'wp_is_application_passwords_available', '__return_true' );
