<?php
declare(strict_types=1);

namespace SmacksSI;

if (!defined('ABSPATH')) { exit; }


use SmacksSI\Admin\AdminMenu;
use SmacksSI\Admin\ReviewPrompt;
use SmacksSI\Api\RestController;
use SmacksSI\Importer\ImportRunner;
use SmacksSI\Queue\QueueManager;

/**
 * Main plugin orchestrator. Singleton because WordPress hooks need a stable instance.
 */
final class Plugin
{
    private static ?Plugin $instance = null;
    private bool $booted = false;

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
        // Private to enforce singleton
    }

    public function boot(): void
    {
        if ($this->booted) {
            return;
        }
        $this->booted = true;

        // WordPress.org auto-loads translations since WP 4.6, so we don't
        // call load_plugin_textdomain() explicitly. Translations are pulled
        // from translate.wordpress.org once the plugin is hosted there.

        // Schema self-heal: if tables are missing or the DB version mismatches
        // (e.g. user copied a new zip over an old install without reactivating),
        // re-run the schema creation. Runs once per request in admin contexts.
        add_action('admin_init', [$this, 'maybeUpgradeSchema'], 1);
        // Also run on REST init so background API calls heal too
        add_action('rest_api_init', [$this, 'maybeUpgradeSchema'], 1);

        // Admin UI
        if (is_admin()) {
            (new AdminMenu())->register();
            (new ReviewPrompt())->register();
        }

        // REST API for the React app
        (new RestController())->register();

        // Queue handlers (must register on every request so Action Scheduler can find them)
        (new QueueManager())->register();
    }

    /**
     * Ensures the plugin's DB tables exist and the schema version matches.
     * Cheap: in the common case (everything is fine) it's a single options lookup.
     * In the recovery case (missing tables) it re-runs dbDelta which is idempotent.
     */
    public function maybeUpgradeSchema(): void
    {
        global $wpdb;
        $installed_version = get_option(Activator::DB_VERSION_OPTION);
        $expected_version = Activator::DB_VERSION;

        // Fast path: version matches AND log table exists
        if ($installed_version === $expected_version) {
            $log_table = $wpdb->prefix . 'smackssi_log';
            // suppress_errors so this probe doesn't pollute the debug output
            $prev = $wpdb->suppress_errors(true);
            // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $exists = $wpdb->get_var("SHOW TABLES LIKE '{$log_table}'") === $log_table;
            $wpdb->suppress_errors($prev);
            if ($exists) return;
        }

        // Recovery path: run activation tasks idempotently
        if (function_exists('smackssi_log')) {
            smackssi_log("Schema upgrade: installed={$installed_version}, expected={$expected_version} - running dbDelta");
        }
        Activator::activate();
    }
}
