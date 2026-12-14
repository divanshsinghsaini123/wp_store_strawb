<?php
declare(strict_types=1);

namespace SmacksSI;

if (!defined('ABSPATH')) { exit; }


/**
 * Handles plugin activation and deactivation.
 *
 * IMPORTANT: dbDelta is extremely picky about SQL formatting:
 * - Each field on its own line
 * - Two spaces after "PRIMARY KEY"
 * - No backticks around field names
 * - Reserved words must be quoted differently or renamed
 * - KEY definitions must follow specific syntax
 *
 * See: https://developer.wordpress.org/reference/functions/dbdelta/
 */
final class Activator
{
    public const DB_VERSION = '1';
    public const DB_VERSION_OPTION = 'smackssi_db_version';

    public static function activate(): void
    {
        // Capture any unexpected output so it doesn't pollute the activation
        ob_start();
        try {
            self::maybeMigrate();
            self::createTables();
            self::createUploadDir();
            update_option(self::DB_VERSION_OPTION, self::DB_VERSION);
        } catch (\Throwable $e) {
            // Log but don't crash activation. Only emit to error log when
            // WP_DEBUG_LOG is enabled - otherwise stay silent in production.
            if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('Smacks! Simple Importer activation error: ' . $e->getMessage());
            }
        }
        ob_end_clean();
    }

    /**
     * Pre-create migrations. Runs before createTables() / dbDelta.
     * Handles cases where a previous version's schema is incompatible
     * with the new version and needs explicit DROP rather than ALTER.
     */
    private static function maybeMigrate(): void
    {
        global $wpdb;
        $current = get_option(self::DB_VERSION_OPTION);
        $prefix = $wpdb->prefix . 'smackssi_';

        // v2 -> v3: the log table used `row_number` which is a reserved word in
        // MySQL 8.0+. dbDelta silently fails to create it. Drop it so dbDelta
        // creates a fresh table with `row_num` instead.
        if ($current === '2' || $current === '1' || $current === false || $current === null) {
            // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $wpdb->query("DROP TABLE IF EXISTS {$prefix}log");
        }
    }

    public static function deactivate(): void
    {
        if (function_exists('as_unschedule_all_actions')) {
            as_unschedule_all_actions('smackssi/process_batch');
        }
    }

    private static function createTables(): void
    {
        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();
        $prefix = $wpdb->prefix . 'smackssi_';

        // dbDelta requires very specific formatting. Renamed reserved words:
        //   `level` -> `log_level` (LEVEL is a MySQL reserved word in some versions)
        //   `status` is fine as field name but quoted for safety in queries

        $imports_sql = "CREATE TABLE {$prefix}imports (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
status varchar(20) NOT NULL DEFAULT 'pending',
content_type varchar(20) NOT NULL DEFAULT 'product',
cpt_slug varchar(50) DEFAULT NULL,
source_type varchar(20) NOT NULL DEFAULT 'csv',
source_file varchar(255) DEFAULT NULL,
mapping longtext DEFAULT NULL,
settings longtext DEFAULT NULL,
total_rows int(11) unsigned DEFAULT 0,
processed_rows int(11) unsigned DEFAULT 0,
success_rows int(11) unsigned DEFAULT 0,
updated_rows int(11) unsigned DEFAULT 0,
skipped_rows int(11) unsigned DEFAULT 0,
failed_rows int(11) unsigned DEFAULT 0,
name varchar(255) DEFAULT NULL,
parent_import_id bigint(20) unsigned DEFAULT NULL,
created_at datetime NOT NULL,
updated_at datetime NOT NULL,
PRIMARY KEY  (id),
KEY status (status),
KEY content_type (content_type),
KEY parent_import_id (parent_import_id)
) {$charset_collate};";

        $mapping_sql = "CREATE TABLE {$prefix}id_map (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
import_id bigint(20) unsigned NOT NULL,
source_identifier varchar(191) NOT NULL,
wc_product_id bigint(20) unsigned NOT NULL,
created_at datetime NOT NULL,
PRIMARY KEY  (id),
UNIQUE KEY source_identifier (source_identifier),
KEY import_id (import_id),
KEY wc_product_id (wc_product_id)
) {$charset_collate};";

        $log_sql = "CREATE TABLE {$prefix}log (
id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
import_id bigint(20) unsigned NOT NULL,
row_num int(11) unsigned NOT NULL,
log_level varchar(10) NOT NULL DEFAULT 'info',
message text,
row_data longtext DEFAULT NULL,
wc_product_id bigint(20) unsigned DEFAULT NULL,
created_at datetime NOT NULL,
PRIMARY KEY  (id),
KEY import_id (import_id),
KEY log_level (log_level)
) {$charset_collate};";

        if (!function_exists('dbDelta')) {
            require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        }

        // Suppress any echoed output from dbDelta itself
        ob_start();
        dbDelta($imports_sql);
        dbDelta($mapping_sql);
        dbDelta($log_sql);
        ob_end_clean();
    }

    private static function createUploadDir(): void
    {
        $upload_dir = wp_upload_dir();
        $smackssi_dir = $upload_dir['basedir'] . '/smackssi';

        if (!file_exists($smackssi_dir)) {
            wp_mkdir_p($smackssi_dir);
            @file_put_contents($smackssi_dir . '/.htaccess', "deny from all\n");
            @file_put_contents($smackssi_dir . '/index.html', '');
        }
    }
}
