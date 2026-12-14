<?php
/**
 * Plugin Name: Smacks! Simple Importer
 * Plugin URI: https://simpleimporter.com
 * Description: Bulk import products, posts, pages, custom post types, and media into WordPress and WooCommerce from CSV, XLSX, XML, or JSON files. Drag-and-drop column mapping with live preview.
 * Version: 0.3.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Smacks
 * Author URI: https://profiles.wordpress.org/simpleimporter/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: smacks-simple-importer
 * Domain Path: /languages
 *
 * WC requires at least: 7.0
 * WC tested up to: 9.5
 *
 * @package Smacks! Simple Importer
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

// Constants
define('SMACKSSI_VERSION', '0.3.0');
define('SMACKSSI_FILE', __FILE__);
define('SMACKSSI_PATH', plugin_dir_path(__FILE__));
define('SMACKSSI_URL', plugin_dir_url(__FILE__));
define('SMACKSSI_BASENAME', plugin_basename(__FILE__));

// Bundled Action Scheduler (self-contained background queue; no external
// dependency needed). Must load at include time so Action Scheduler can
// register itself on plugins_loaded priority 0, before this plugin boots.
// Its version negotiation makes this safe even when WooCommerce or another
// plugin ships its own copy.
if (file_exists(SMACKSSI_PATH . 'libs/action-scheduler/action-scheduler.php')) {
    require_once SMACKSSI_PATH . 'libs/action-scheduler/action-scheduler.php';
}

// Where "Go Pro" links point. The marketing site owns pricing and the
// checkout, so everything routes there as the single source of truth.
if (!defined('SMACKSSI_PRO_URL')) {
    define('SMACKSSI_PRO_URL', 'https://simpleimporter.com');
}

// Dedicated log file for Smacks! Simple Importer. Lives in wp-content/uploads
// so it's writable by the same user that owns WordPress's media uploads.
// Separate from WP's own debug.log so the plugin's Debug Log admin page shows
// ONLY this plugin's entries, not the entire site's noise.
//
// wp_upload_dir() requires WP core to be loaded, so we defer this until the
// plugins_loaded hook fires.
add_action('plugins_loaded', function () {
    if (!defined('SMACKSSI_LOG_FILE') && function_exists('wp_upload_dir')) {
        $uploads = wp_upload_dir(null, false);
        if (!empty($uploads['basedir'])) {
            define('SMACKSSI_LOG_FILE', $uploads['basedir'] . '/smackssi-debug.log');
        }
    }
}, 1);

// Plugin logger - writes to the plugin's own log file. Always active (no
// WP_DEBUG requirement) so the Debug Log admin page is useful on production
// sites where WP_DEBUG is correctly turned off. Caps file at 2MB by rotating
// to .old when it grows past that so we don't fill the disk.
if (!function_exists('smackssi_log')) {
    function smackssi_log($message, $context = null) {
        if (!defined('SMACKSSI_LOG_FILE')) {
            // Constant not yet defined (called before plugins_loaded).
            // Fall back to error_log so we don't drop the entry.
            if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
                $text = is_string($message) ? $message : wp_json_encode($message);
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('[Smacks Simple Importer] ' . $text);
            }
            return;
        }
        $log_file = SMACKSSI_LOG_FILE;

        // Rotate when log exceeds 2MB. Keep one .old file for history.
        if (file_exists($log_file) && filesize($log_file) > 2 * 1024 * 1024) {
            // This runs in the early-boot logger, which is intentionally free
            // of WP dependencies (it can fire before plugins_loaded). WP_Filesystem
            // is not initialized yet and is too heavy to bootstrap on every log
            // write, so a direct rename of our own log file in uploads is used.
            // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
            @rename($log_file, $log_file . '.old');
        }

        $text = is_string($message) ? $message : wp_json_encode($message);
        if ($context !== null) {
            $text .= ' | ' . wp_json_encode($context);
        }
        $line = '[' . gmdate('Y-m-d H:i:s') . ' UTC] ' . $text . "\n";

        // Atomic append: LOCK_EX | FILE_APPEND.
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
        @file_put_contents($log_file, $line, FILE_APPEND | LOCK_EX);

        // ALSO mirror to WP's debug.log when WP_DEBUG is on, so developers
        // tailing both files don't miss anything either way.
        if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
            error_log('[Smacks Simple Importer] ' . $text);
        }
    }
}



// Composer autoloader (we'll use it for PSR-4)
if (file_exists(SMACKSSI_PATH . 'vendor/autoload.php')) {
    require_once SMACKSSI_PATH . 'vendor/autoload.php';
} else {
    // Fallback: simple PSR-4 autoloader for development without Composer
    spl_autoload_register(function ($class) {
        $prefix = 'SmacksSI\\';
        $base_dir = SMACKSSI_PATH . 'src/';

        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) {
            return;
        }

        $relative_class = substr($class, $len);
        $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';

        if (file_exists($file)) {
            require $file;
        }
    });
}

// Bootstrap. WooCommerce is optional - the plugin imports posts, pages,
// custom post types, and media without it. When WC is active, product
// imports also become available. Action Scheduler is required for the
// background queue; it ships with WC but is also available standalone.
add_action('plugins_loaded', function () {
    if (!function_exists('as_schedule_single_action')) {
        // Action Scheduler isn't loaded. It's bundled with WooCommerce but can
        // also be installed as a standalone library. Show a notice and bail.
        add_action('admin_notices', function () {
            echo '<div class="notice notice-error"><p>';
            echo esc_html__('Smacks! Simple Importer requires Action Scheduler. The simplest way to provide it is to install and activate WooCommerce (which bundles it), or install the standalone Action Scheduler plugin.', 'smacks-simple-importer');
            echo '</p></div>';
        });
        return;
    }

    // Boot the plugin
    \SmacksSI\Plugin::instance()->boot();
}, 20);

// Activation
register_activation_hook(__FILE__, function () {
    \SmacksSI\Activator::activate();
});

// Deactivation
register_deactivation_hook(__FILE__, function () {
    \SmacksSI\Activator::deactivate();
});

// Declare HPOS compatibility (WooCommerce High-Performance Order Storage)
add_action('before_woocommerce_init', function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            __FILE__,
            true
        );
    }
});
